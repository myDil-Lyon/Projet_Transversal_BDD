-- =====================================================================
-- 07 - Rôles, utilisateurs MySQL et privilèges (GRANT / REVOKE)
--
--   role_client : lit le catalogue (vues) et n'agit QUE via des procédures.
--                 Aucun accès direct aux tables.
--   role_admin  : gère les produits et les livraisons, sans accès aux mots de
--                 passe ni aux données de paiement brutes.
--   role_fournisseur : n'agit que sur ses produits, via 5 procédures.
--   role_notifications : prépare et marque les e-mails de relance (script PHP).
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

DROP ROLE IF EXISTS role_client, role_admin, role_fournisseur, role_notifications, role_backup;
CREATE ROLE role_client, role_admin, role_fournisseur, role_notifications, role_backup;

-- ---------------------------------------------------------------------
-- role_client : aucun accès aux tables
-- ---------------------------------------------------------------------
GRANT SELECT ON ecommerce.v_catalogue  TO role_client;
GRANT SELECT ON ecommerce.v_categories TO role_client;

GRANT EXECUTE ON PROCEDURE ecommerce.inscrireUtilisateur        TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.obtenirUtilisateurParEmail TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.afficherProduitsCategorie  TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.passerCommande             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.enregistrerPaiement        TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.annulerCommande            TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.mesCommandes               TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.detailCommande             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.inscrireFournisseur        TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.activerInvitation          TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.modifierProfil             TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.modifierMotDePasse         TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.enregistrerEchecConnexion  TO role_client;
GRANT EXECUTE ON PROCEDURE ecommerce.reinitialiserEchecsConnexion TO role_client;

-- ---------------------------------------------------------------------
-- role_fournisseur : ses produits seulement, aucun accès aux tables
-- ---------------------------------------------------------------------
GRANT SELECT ON ecommerce.v_categories TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.maBoutique                  TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.produitsFournisseur         TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.ajouterProduitFournisseur   TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.modifierProduitFournisseur  TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.renommerBoutique            TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.deposerJustificatif         TO role_fournisseur;
GRANT EXECUTE ON PROCEDURE ecommerce.mesJustificatifs            TO role_fournisseur;

-- ---------------------------------------------------------------------
-- role_admin : gère les produits, suit et livre les commandes
-- ---------------------------------------------------------------------
GRANT SELECT, INSERT, UPDATE, DELETE ON ecommerce.produits TO role_admin;
GRANT SELECT ON ecommerce.categories            TO role_admin;
GRANT SELECT ON ecommerce.v_categories          TO role_admin;
GRANT SELECT ON ecommerce.v_commandes           TO role_admin;
GRANT SELECT ON ecommerce.v_details_commandes   TO role_admin;
GRANT SELECT ON ecommerce.v_paiements_securises TO role_admin;

GRANT EXECUTE ON PROCEDURE ecommerce.ajouterProduit       TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.expedierCommande     TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.confirmerLivraison   TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.exporterCommandesCSV TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.alerteStockFaible    TO role_admin;

GRANT SELECT ON ecommerce.v_fournisseurs TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.inviterFournisseur   TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.renouvelerInvitation TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.deciderFournisseur   TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.validerProduit       TO role_admin;

-- pièces justificatives (liste sans contenu) et journal d'audit
GRANT SELECT ON ecommerce.v_justificatifs TO role_admin;
GRANT SELECT ON ecommerce.v_journal_audit TO role_admin;
GRANT EXECUTE ON PROCEDURE ecommerce.lireJustificatif TO role_admin;

-- REVOKE : un produit ne se supprime pas, il est retiré de la vente
REVOKE DELETE ON ecommerce.produits FROM role_admin;

-- ---------------------------------------------------------------------
-- role_notifications : relances des dossiers incomplets (scripts/relances.php)
-- ---------------------------------------------------------------------
GRANT EXECUTE ON PROCEDURE ecommerce.relancerDossiersIncomplets TO role_notifications;
GRANT EXECUTE ON PROCEDURE ecommerce.notificationsAEnvoyer      TO role_notifications;
GRANT EXECUTE ON PROCEDURE ecommerce.marquerNotification        TO role_notifications;

-- ---------------------------------------------------------------------
-- role_backup (utilisé par scripts/backup.sh)
-- ---------------------------------------------------------------------
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, EVENT ON ecommerce.* TO role_backup;
GRANT PROCESS, SHOW_ROUTINE ON *.* TO role_backup;

-- ---------------------------------------------------------------------
-- Comptes MySQL utilisés par l'application
-- ---------------------------------------------------------------------
DROP USER IF EXISTS 'app_client'@'%', 'app_admin'@'%', 'app_fournisseur'@'%', 'app_notifications'@'%', 'ecommerce_backup'@'localhost';

CREATE USER 'app_client'@'%' IDENTIFIED BY 'client_dev_password';
CREATE USER 'app_admin'@'%'  IDENTIFIED BY 'admin_dev_password';
CREATE USER 'app_fournisseur'@'%' IDENTIFIED BY 'fournisseur_dev_password';
CREATE USER 'app_notifications'@'%' IDENTIFIED BY 'notifications_dev_password';
CREATE USER 'ecommerce_backup'@'localhost' IDENTIFIED BY 'backup_dev_password';

GRANT role_client TO 'app_client'@'%';
GRANT role_admin  TO 'app_admin'@'%';
GRANT role_fournisseur TO 'app_fournisseur'@'%';
GRANT role_notifications TO 'app_notifications'@'%';
GRANT role_backup TO 'ecommerce_backup'@'localhost';

-- Les rôles doivent être activés par défaut à la connexion
SET DEFAULT ROLE ALL TO 'app_client'@'%', 'app_admin'@'%', 'app_fournisseur'@'%', 'app_notifications'@'%', 'ecommerce_backup'@'localhost';
