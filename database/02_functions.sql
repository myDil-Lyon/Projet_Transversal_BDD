-- =====================================================================
-- 02 - Fonctions
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- Montant total d'une commande (demandé par le sujet)
CREATE FUNCTION totalCommande(p_id_commande INT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);

  SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
    INTO v_total
    FROM details_commandes
   WHERE id_commande = p_id_commande;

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

DELIMITER ;
