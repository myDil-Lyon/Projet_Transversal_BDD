-- =====================================================================
-- 09 - Événements planifiés (event scheduler de MySQL, actif par défaut)
--
-- Une commande jamais payée bloque du stock. Toutes les heures, les
-- commandes « en_attente » depuis plus de 48 h sont annulées : le trigger
-- trg_commandes_after_update remet alors les produits en stock.
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DROP EVENT IF EXISTS evt_annuler_commandes_impayees;

CREATE EVENT evt_annuler_commandes_impayees
  ON SCHEDULE EVERY 1 HOUR
  STARTS CURRENT_TIMESTAMP + INTERVAL 5 MINUTE
  ON COMPLETION PRESERVE
  COMMENT 'Annule les commandes en attente de paiement depuis plus de 48 h'
  DO CALL annulerCommandesImpayees(48);
