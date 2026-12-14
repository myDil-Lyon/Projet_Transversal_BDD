-- =====================================================================
-- 05 - Procédures à curseurs
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- ---------------------------------------------------------------------
-- afficherProduitsCategorie (demandé par le sujet)
-- Parcourt les produits d'une catégorie avec un curseur et prépare
-- l'affichage : rang, prix formaté, libellé de disponibilité.
-- ---------------------------------------------------------------------
CREATE PROCEDURE afficherProduitsCategorie(IN p_id_categorie INT UNSIGNED)
BEGIN
  DECLARE v_fini   BOOLEAN DEFAULT FALSE;
  DECLARE v_rang   INT DEFAULT 0;
  DECLARE v_id     INT UNSIGNED;
  DECLARE v_nom    VARCHAR(150);
  DECLARE v_prix   DECIMAL(10,2);
  DECLARE v_stock  INT;
  DECLARE v_image  VARCHAR(255);

  DECLARE cur_produits CURSOR FOR
    SELECT id_produit, nom, prix, stock, image_url
      FROM produits
     WHERE id_categorie = p_id_categorie
       AND actif = TRUE
     ORDER BY nom;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fini = TRUE;

  IF NOT EXISTS (SELECT 1 FROM categories WHERE id_categorie = p_id_categorie) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Catégorie inexistante';
  END IF;

  DROP TEMPORARY TABLE IF EXISTS tmp_affichage_produits;
  CREATE TEMPORARY TABLE tmp_affichage_produits (
    rang            INT,
    id_produit      INT UNSIGNED,
    nom             VARCHAR(150),
    prix            DECIMAL(10,2),
    prix_affiche    VARCHAR(20),
    stock           INT,
    disponibilite   VARCHAR(20),
    image_url       VARCHAR(255)
  );

  OPEN cur_produits;

  lecture: LOOP
    FETCH cur_produits INTO v_id, v_nom, v_prix, v_stock, v_image;
    IF v_fini THEN
      LEAVE lecture;
    END IF;

    SET v_rang = v_rang + 1;

    INSERT INTO tmp_affichage_produits
    VALUES (v_rang, v_id, v_nom, v_prix,
            CONCAT(REPLACE(FORMAT(v_prix, 2, 'de_DE'), '.', ' '), ' €'),
            v_stock,
            CASE
              WHEN v_stock = 0  THEN 'Rupture'
              WHEN v_stock < 10 THEN 'Stock faible'
              ELSE 'En stock'
            END,
            v_image);
  END LOOP lecture;

  CLOSE cur_produits;

  SELECT * FROM tmp_affichage_produits ORDER BY rang;
  DROP TEMPORARY TABLE tmp_affichage_produits;
END$$

-- ---------------------------------------------------------------------
-- Bonus : alerteStockFaible
-- Parcourt les produits actifs sous le seuil et calcule la quantité
-- à recommander pour revenir à 3 fois le seuil.
-- ---------------------------------------------------------------------
CREATE PROCEDURE alerteStockFaible(IN p_seuil INT)
BEGIN
  DECLARE v_fini       BOOLEAN DEFAULT FALSE;
  DECLARE v_id         INT UNSIGNED;
  DECLARE v_nom        VARCHAR(150);
  DECLARE v_categorie  VARCHAR(100);
  DECLARE v_stock      INT;

  DECLARE cur_stock CURSOR FOR
    SELECT p.id_produit, p.nom, c.nom, p.stock
      FROM produits p
      JOIN categories c ON c.id_categorie = p.id_categorie
     WHERE p.actif = TRUE
       AND p.stock < p_seuil
     ORDER BY p.stock, p.nom;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fini = TRUE;

  IF p_seuil IS NULL OR p_seuil <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le seuil doit être strictement positif';
  END IF;

  DROP TEMPORARY TABLE IF EXISTS tmp_alertes;
  CREATE TEMPORARY TABLE tmp_alertes (
    id_produit           INT UNSIGNED,
    produit              VARCHAR(150),
    categorie            VARCHAR(100),
    stock                INT,
    niveau               VARCHAR(10),
    quantite_a_commander INT
  );

  OPEN cur_stock;

  lecture: LOOP
    FETCH cur_stock INTO v_id, v_nom, v_categorie, v_stock;
    IF v_fini THEN
      LEAVE lecture;
    END IF;

    INSERT INTO tmp_alertes
    VALUES (v_id, v_nom, v_categorie, v_stock,
            IF(v_stock = 0, 'CRITIQUE', 'FAIBLE'),
            p_seuil * 3 - v_stock);
  END LOOP lecture;

  CLOSE cur_stock;

  SELECT * FROM tmp_alertes;
  DROP TEMPORARY TABLE tmp_alertes;
END$$

-- ---------------------------------------------------------------------
-- Bonus : rapportVentesMensuel
-- Curseur sur les catégories ; pour chacune, calcule le CA et le nombre
-- d'articles vendus sur le mois (commandes payées, expédiées ou livrées,
-- comme le chiffre d'affaires du tableau de bord).
-- ---------------------------------------------------------------------
CREATE PROCEDURE rapportVentesMensuel(IN p_annee INT, IN p_mois INT)
BEGIN
  DECLARE v_fini        BOOLEAN DEFAULT FALSE;
  DECLARE v_id_cat      INT UNSIGNED;
  DECLARE v_nom_cat     VARCHAR(100);
  DECLARE v_ca          DECIMAL(12,2);
  DECLARE v_articles    INT;
  DECLARE v_commandes   INT;
  DECLARE v_debut       DATE;

  DECLARE cur_categories CURSOR FOR
    SELECT id_categorie, nom FROM categories ORDER BY nom;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fini = TRUE;

  IF p_mois NOT BETWEEN 1 AND 12 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Mois invalide';
  END IF;

  SET v_debut = MAKEDATE(p_annee, 1) + INTERVAL (p_mois - 1) MONTH;

  DROP TEMPORARY TABLE IF EXISTS tmp_rapport;
  CREATE TEMPORARY TABLE tmp_rapport (
    categorie         VARCHAR(100),
    nb_commandes      INT,
    articles_vendus   INT,
    chiffre_affaires  DECIMAL(12,2)
  );

  OPEN cur_categories;

  lecture: LOOP
    FETCH cur_categories INTO v_id_cat, v_nom_cat;
    IF v_fini THEN
      LEAVE lecture;
    END IF;

    SELECT COUNT(DISTINCT c.id_commande),
           COALESCE(SUM(d.quantite), 0),
           COALESCE(SUM(d.quantite * prixALaDate(d.id_produit, c.date_commande)), 0)
      INTO v_commandes, v_articles, v_ca
      FROM details_commandes d
      JOIN commandes c ON c.id_commande = d.id_commande
      JOIN produits  p ON p.id_produit  = d.id_produit
     WHERE p.id_categorie = v_id_cat
       AND c.statut IN ('payee', 'expediee', 'livree')
       AND c.date_commande >= v_debut
       AND c.date_commande <  v_debut + INTERVAL 1 MONTH;

    INSERT INTO tmp_rapport VALUES (v_nom_cat, v_commandes, v_articles, v_ca);
  END LOOP lecture;

  CLOSE cur_categories;

  SELECT * FROM tmp_rapport ORDER BY chiffre_affaires DESC;
  DROP TEMPORARY TABLE tmp_rapport;
END$$

DELIMITER ;
