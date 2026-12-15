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

-- piecesManquantes : liste, en français, des pièces que le fournisseur n'a pas
-- encore déposées (NULL si son dossier est complet)
CREATE FUNCTION piecesManquantes(p_id_fournisseur INT UNSIGNED)
RETURNS VARCHAR(100)
READS SQL DATA
BEGIN
  DECLARE v_kbis     INT;
  DECLARE v_identite INT;

  SELECT COUNT(*) INTO v_kbis FROM justificatifs
   WHERE id_fournisseur = p_id_fournisseur AND type = 'kbis';
  SELECT COUNT(*) INTO v_identite FROM justificatifs
   WHERE id_fournisseur = p_id_fournisseur AND type = 'identite';

  RETURN NULLIF(CONCAT_WS(', ',
                          IF(v_kbis = 0, 'l''extrait Kbis', NULL),
                          IF(v_identite = 0, 'la pièce d''identité', NULL)), '');
END$$

DELIMITER ;
