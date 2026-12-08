-- =====================================================================
-- 02 - Fonctions
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- Prix d'un produit à une date donnée, reconstitué depuis l'historique :
--   * s'il y a eu un changement de prix APRÈS cette date, le prix de l'époque
--     est l'ancienne valeur du premier de ces changements ;
--   * sinon, c'est le prix actuel du produit.
CREATE FUNCTION prixALaDate(p_id_produit INT UNSIGNED, p_date DATETIME(6))
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_prix DECIMAL(10,2) DEFAULT NULL;

  SELECT ancienne_valeur INTO v_prix
    FROM historique_produits
   WHERE id_produit = p_id_produit
     AND type_modification = 'prix'
     AND date_modification > p_date
   ORDER BY date_modification, id_historique
   LIMIT 1;

  IF v_prix IS NULL THEN
    SELECT prix INTO v_prix FROM produits WHERE id_produit = p_id_produit;
  END IF;

  RETURN v_prix;
END$$

-- Montant total d'une commande (demandé par le sujet) :
-- quantités × prix des produits à la date de la commande
CREATE FUNCTION totalCommande(p_id_commande INT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);

  SELECT COALESCE(SUM(d.quantite * prixALaDate(d.id_produit, c.date_commande)), 0)
    INTO v_total
    FROM details_commandes d
    JOIN commandes c ON c.id_commande = d.id_commande
   WHERE d.id_commande = p_id_commande;

  RETURN v_total;
END$$

-- Bonus : stock disponible d'un produit (-1 si le produit n'existe pas)
CREATE FUNCTION stockDisponible(p_id_produit INT UNSIGNED)
RETURNS INT
READS SQL DATA
BEGIN
  DECLARE v_stock INT DEFAULT -1;

  SELECT stock INTO v_stock
    FROM produits
   WHERE id_produit = p_id_produit;

  RETURN v_stock;
END$$

-- Bonus : nombre de commandes (non annulées) d'un client
CREATE FUNCTION nbCommandesClient(p_id_utilisateur INT UNSIGNED)
RETURNS INT
READS SQL DATA
BEGIN
  DECLARE v_nb INT;

  SELECT COUNT(*) INTO v_nb
    FROM commandes
   WHERE id_utilisateur = p_id_utilisateur
     AND statut <> 'annulee';

  RETURN v_nb;
END$$

-- noteMoyenne : moyenne des avis d'un produit, arrondie à 1 décimale ;
-- NULL si le produit n'a encore aucun avis
CREATE FUNCTION noteMoyenne(p_id_produit INT UNSIGNED)
RETURNS DECIMAL(2,1)
READS SQL DATA
BEGIN
  DECLARE v_moyenne DECIMAL(2,1);

  SELECT ROUND(AVG(note), 1) INTO v_moyenne
    FROM avis
   WHERE id_produit = p_id_produit;

  RETURN v_moyenne;
END$$

DELIMITER ;
