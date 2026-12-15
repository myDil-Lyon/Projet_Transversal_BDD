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

-- Nouveautés : le client ne touche ni au journal, ni aux pièces, ni aux e-mails en attente
SELECT * FROM journal_audit;                               -- ERREUR ATTENDUE : SELECT denied
SELECT * FROM v_journal_audit;                             -- ERREUR ATTENDUE : SELECT denied
SELECT * FROM justificatifs;                               -- ERREUR ATTENDUE : SELECT denied
SELECT * FROM tentatives_connexion;                        -- ERREUR ATTENDUE : SELECT denied
DELETE FROM journal_audit;                                 -- ERREUR ATTENDUE : DELETE denied
CALL lireJustificatif(1);                                  -- ERREUR ATTENDUE : execute denied
CALL deposerJustificatif(5, 'kbis', 'x.png', 'image/png', 'AA==');   -- ERREUR ATTENDUE : execute denied (réservé au fournisseur)
CALL relancerDossiersIncomplets(0);                        -- ERREUR ATTENDUE : execute denied
CALL notificationsAEnvoyer(10);                            -- ERREUR ATTENDUE : execute denied
-- autorisé : le comptage des échecs de connexion
CALL enregistrerEchecConnexion('essai.privileges@mail.test');
CALL reinitialiserEchecsConnexion('essai.privileges@mail.test');
