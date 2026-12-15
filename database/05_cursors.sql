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
       AND actif = TRUE AND validation = 'valide'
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
     WHERE p.actif = TRUE AND p.validation = 'valide'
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
-- relancerDossiersIncomplets
-- Parcourt avec un curseur les fournisseurs dont le dossier est incomplet
-- (Kbis ou pièce d'identité manquant) et prépare un e-mail pour chacun.
-- MySQL ne peut pas envoyer d'e-mail : le message est placé dans la table
-- notifications, et le script scripts/relances.php l'envoie.
--   p_delai_jours : pas de nouvelle relance avant ce nombre de jours depuis
--                   l'inscription ou la dernière relance (0 = tout de suite)
-- ---------------------------------------------------------------------
CREATE PROCEDURE relancerDossiersIncomplets(IN p_delai_jours INT)
BEGIN
  DECLARE v_fini      BOOLEAN DEFAULT FALSE;
  DECLARE v_id        INT UNSIGNED;
  DECLARE v_prenom    VARCHAR(100);
  DECLARE v_boutique  VARCHAR(150);
  DECLARE v_manque    VARCHAR(100);
  DECLARE v_nb        INT DEFAULT 0;

  DECLARE cur_dossiers CURSOR FOR
    SELECT f.id_utilisateur, u.prenom, f.nom_boutique, piecesManquantes(f.id_utilisateur)
      FROM fournisseurs f
      JOIN utilisateurs u ON u.id_utilisateur = f.id_utilisateur
     WHERE f.statut IN ('en_attente', 'approuve')
       AND u.actif = TRUE
       AND u.mot_de_passe_hash <> '!'          -- une invitation non suivie n'a pas encore de compte actif
       AND piecesManquantes(f.id_utilisateur) IS NOT NULL
       AND COALESCE(f.derniere_relance, f.date_demande) <= NOW() - INTERVAL p_delai_jours DAY;

  DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fini = TRUE;

  IF p_delai_jours IS NULL OR p_delai_jours < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Le délai doit être positif ou nul';
  END IF;

  OPEN cur_dossiers;

  lecture: LOOP
    FETCH cur_dossiers INTO v_id, v_prenom, v_boutique, v_manque;
    IF v_fini THEN
      LEAVE lecture;
    END IF;

    INSERT INTO notifications (id_utilisateur, type, sujet, corps)
    VALUES (v_id, 'dossier_incomplet', 'Comptoir : votre dossier fournisseur est incomplet',
            CONCAT('Bonjour ', v_prenom, ',\n\n',
                   'Votre demande pour la boutique « ', v_boutique, ' » ne peut pas encore être examinée : ',
                   'il manque ', v_manque, '.\n',
                   'Déposez ces pièces (PDF, PNG ou JPEG, 2 Mo au plus) depuis votre espace fournisseur.\n'));

    UPDATE fournisseurs SET derniere_relance = NOW() WHERE id_utilisateur = v_id;

    INSERT INTO journal_audit (compte, action, cible, id_cible, details)
    VALUES (USER(), 'relance_dossier', 'fournisseurs', v_id, CONCAT('Manque : ', v_manque));

    SET v_nb = v_nb + 1;
  END LOOP lecture;

  CLOSE cur_dossiers;

  SELECT v_nb AS relances_creees;
END$$

DELIMITER ;
