-- =====================================================================
-- Tests des droits (compte app_client) : mysql -uapp_client -p --force ecommerce < test_privileges.sql
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Autorisé : les vues du catalogue et les procédures du site
SELECT COUNT(*) AS produits_en_vente FROM v_catalogue;
CALL afficherProduitsCategorie(1);

-- Tout le reste doit être refusé
SELECT * FROM utilisateurs;                                -- ERREUR ATTENDUE : SELECT denied
SELECT * FROM paiements;                                   -- ERREUR ATTENDUE : SELECT denied
SELECT * FROM v_paiements_securises;                       -- ERREUR ATTENDUE : SELECT denied
UPDATE produits SET prix = 0;                              -- ERREUR ATTENDUE : UPDATE denied
CALL ajouterProduit(1, 'Pirate', NULL, 0, 1, NULL, @x);    -- ERREUR ATTENDUE : execute denied
CALL expedierCommande(1, 'x', 'y');                        -- ERREUR ATTENDUE : execute denied
CALL exporterCommandesCSV(CURDATE(), CURDATE());           -- ERREUR ATTENDUE : execute denied

-- Compte app_fournisseur : mysql -uapp_fournisseur -p --force ecommerce
--   autorisé : CALL produitsFournisseur(5);
--   refusé   : SELECT * FROM produits;   CALL validerProduit(1, TRUE, NULL);
