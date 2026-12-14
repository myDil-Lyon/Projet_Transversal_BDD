-- =====================================================================
-- 07 - Rôles, utilisateurs MySQL et privilèges (GRANT / REVOKE)
--
--   role_client : lit le catalogue (vues) et n'agit QUE via des procédures.
--                 Aucun accès direct aux tables.
--   role_admin  : gère le catalogue et les commandes, mais ne voit ni les
--                 mots de passe ni les données de paiement brutes.
--   role_backup : lecture seule pour mysqldump.
--
-- Les procédures sont en SQL SECURITY DEFINER (valeur par défaut) : elles
-- s'exécutent avec les droits de leur créateur, ce qui permet d'accorder
-- EXECUTE sans donner l'accès aux tables sous-jacentes.
--
-- ⚠️ Mots de passe de DÉVELOPPEMENT. En production :
--    ALTER USER 'app_client'@'localhost' IDENTIFIED BY '<mot de passe fort>';
--    et remplacer l'hôte '%' par 'localhost' (PHP et MySQL sur la même VM).
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

DROP ROLE IF EXISTS role_client, role_admin, role_backup;
CREATE ROLE role_client, role_admin, role_backup;

-- ---------------------------------------------------------------------
-- role_client
-- ---------------------------------------------------------------------
GRANT SELECT ON ecommerce.v_catalogue  TO role_client;
GRANT SELECT ON ecommerce.v_categories TO role_client;

GRANT EXECUTE ON PROCEDURE ecommerce.inscrireUtilisateur        TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.obtenirUtilisateurParEmail TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.enregistrerEchecConnexion    TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.reinitialiserEchecsConnexion TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.afficherProduitsCategorie  TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.rechercherProduits         TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.ajouterAdresse             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.retirerAdresse             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.mesAdresses                TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.passerCommande             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.enregistrerPaiement        TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.annulerCommande            TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.mesCommandes               TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.detailCommande             TO role_client;
GRANT EXECUTE ON FUNCTION  ecommerce.totalCommande              TO role_client;
GRANT EXECUTE ON FUNCTION  ecommerce.stockDisponible            TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.monProfil                  TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.modifierProfil             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.changerMotDePasse          TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.definirAdresseParDefaut    TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.donnerAvis                 TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.avisProduit                TO role_client;
GRANT EXECUTE ON FUNCTION  ecommerce.noteMoyenne                TO role_client;

-- ---------------------------------------------------------------------
-- role_admin
-- ---------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.categories        TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.produits          TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.commandes         TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.details_commandes TO role_admin;
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.livraisons        TO role_admin;
GRANT SELECT                         ON ecommerce.adresses              TO role_admin;
GRANT SELECT                         ON ecommerce.utilisateurs_adresses TO role_admin;
GRANT SELECT                         ON ecommerce.historique_produits   TO role_admin;
GRANT SELECT, DELETE                 ON ecommerce.avis                  TO role_admin;   -- modération

-- Utilisateurs : privilèges au niveau COLONNE. L'admin peut changer le rôle
-- ou désactiver un compte, mais ne peut pas lire le hash du mot de passe.
GRANT SELECT (id_utilisateur), UPDATE (role, actif) ON ecommerce.utilisateurs TO role_admin;

-- Données sensibles : uniquement à travers les vues
GRANT SELECT ON ecommerce.v_catalogue           TO role_admin;
GRANT SELECT ON ecommerce.v_categories          TO role_admin;
GRANT SELECT ON ecommerce.v_utilisateurs        TO role_admin;
GRANT SELECT ON ecommerce.v_paiements_securises TO role_admin;
GRANT SELECT ON ecommerce.v_commandes           TO role_admin;
GRANT SELECT ON ecommerce.v_details_commandes   TO role_admin;

-- Toutes les procédures et fonctions de la base
GRANT EXECUTE ON ecommerce.* TO role_admin;

-- REVOKE : commandes, lignes et livraisons sont en lecture seule pour l'admin.
-- Écrire directement contournerait les procédures (stock, total, livraison
-- synchronisée) ; une commande ne se supprime jamais, elle s'annule
-- (annulerCommande => remise en stock + remboursement par trigger).
REVOKE INSERT, UPDATE, DELETE ON ecommerce.commandes         FROM role_admin;
REVOKE INSERT, UPDATE, DELETE ON ecommerce.details_commandes FROM role_admin;
REVOKE INSERT, UPDATE, DELETE ON ecommerce.livraisons        FROM role_admin;

-- ---------------------------------------------------------------------
-- role_backup (utilisé par scripts/backup.sh)
-- ---------------------------------------------------------------------
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT ON ecommerce.* TO role_backup;
GRANT PROCESS, SHOW_ROUTINE ON *.* TO role_backup;

-- ---------------------------------------------------------------------
-- Comptes MySQL utilisés par l'application
-- ---------------------------------------------------------------------
DROP USER IF EXISTS 'app_client'@'%', 'app_admin'@'%', 'ecommerce_backup'@'localhost';

CREATE USER 'app_client'@'%' IDENTIFIED BY 'client_dev_password';
CREATE USER 'app_admin'@'%'  IDENTIFIED BY 'admin_dev_password';
CREATE USER 'ecommerce_backup'@'localhost' IDENTIFIED BY 'backup_dev_password';

GRANT role_client TO 'app_client'@'%';
GRANT role_admin  TO 'app_admin'@'%';
GRANT role_backup TO 'ecommerce_backup'@'localhost';

-- Les rôles doivent être activés par défaut à la connexion
SET DEFAULT ROLE ALL TO 'app_client'@'%', 'app_admin'@'%', 'ecommerce_backup'@'localhost';
