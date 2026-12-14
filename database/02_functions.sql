-- =====================================================================
-- 02 - Fonction
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DELIMITER $$

-- totalCommande (demandée par le sujet) : somme des quantités x prix payé
CREATE FUNCTION totalCommande(p_id_commande INT UNSIGNED)
RETURNS DECIMAL(10,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(10,2);

  SELECT COALESCE(SUM(quantite * prix_unitaire), 0) INTO v_total
    FROM details_commandes
   WHERE id_commande = p_id_commande;

  RETURN v_total;
END$$

DELIMITER ;
