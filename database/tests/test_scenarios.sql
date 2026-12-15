-- =====================================================================
-- Tests des règles (compte root) : mysql -uroot -p --force ecommerce < test_scenarios.sql
-- =====================================================================
USE ecommerce;
SET NAMES utf8mb4;

-- Les lignes « ERREUR ATTENDUE » doivent échouer avec le message indiqué.

-- ajouterProduit
CALL ajouterProduit(2, 'Produit de test', 'Pour les tests', 10.00, 3, NULL, @p);
SELECT @p AS produit_cree;
CALL ajouterProduit(2, 'Prix négatif', NULL, -1, 3, NULL, @x);        -- ERREUR ATTENDUE : prix positif
CALL ajouterProduit(99, 'Sans catégorie', NULL, 1, 1, NULL, @x);      -- ERREUR ATTENDUE : catégorie inexistante

-- curseurs
CALL afficherProduitsCategorie(1);
CALL afficherProduitsCategorie(99);                                    -- ERREUR ATTENDUE : catégorie inexistante
CALL alerteStockFaible(10);

-- passerCommande : tout ou rien
SELECT stock AS stock_avant FROM produits WHERE id_produit = 2;
CALL passerCommande(2, '1 rue Test', '69000', 'Lyon', CONCAT('[{"id_produit": 2, "quantite": 1}, {"id_produit": ', @p, ', "quantite": 50}]'), @x);  -- ERREUR ATTENDUE : stock insuffisant
SELECT stock AS stock_inchange FROM produits WHERE id_produit = 2;
CALL passerCommande(2, '', '69000', 'Lyon', '[{"id_produit": 2, "quantite": 1}]', @x);   -- ERREUR ATTENDUE : adresse incomplète
CALL passerCommande(2, '1 rue Test', '69000', 'Lyon', '[]', @x);                          -- ERREUR ATTENDUE : panier vide

CALL passerCommande(2, '1 rue Test', '69000', 'Lyon', '[{"id_produit": 2, "quantite": 2}]', @c);
SELECT stock AS stock_moins_2 FROM produits WHERE id_produit = 2;
SELECT @c AS commande, totalCommande(@c) AS total;

-- le prix payé ne change pas si le catalogue change
UPDATE produits SET prix = prix + 100 WHERE id_produit = 2;
SELECT totalCommande(@c) AS total_inchange;

-- cycle de vie
CALL expedierCommande(@c, 'Colissimo', 'X1');                          -- ERREUR ATTENDUE : pas encore payée
CALL enregistrerPaiement(@c, 'carte', 'tok_test', '1111', 'Alice', 3); -- ERREUR ATTENDUE : commande d'un autre client
CALL enregistrerPaiement(@c, 'carte', 'tok_test', '1111', 'Alice', 2);
CALL annulerCommande(@c, 2);
SELECT stock AS stock_retabli FROM produits WHERE id_produit = 2;
SELECT statut AS paiement FROM paiements WHERE id_commande = @c;
CALL annulerCommande(@c, 2);                                           -- ERREUR ATTENDUE : déjà annulée
CALL confirmerLivraison(@c);                                           -- ERREUR ATTENDUE : pas expédiée

-- comptes
CALL inscrireUtilisateur('Test', 'Test', 'alice.martin@mail.test', 'x', @u);   -- ERREUR ATTENDUE : e-mail déjà utilisé
CALL detailCommande(@c, 3);                                            -- ERREUR ATTENDUE : commande introuvable

-- export
CALL exporterCommandesCSV(CURDATE(), CURDATE());
CALL exporterCommandesCSV('2027-01-02', '2027-01-01');                 -- ERREUR ATTENDUE : période invalide

-- vue masquée
SELECT * FROM v_paiements_securises LIMIT 3;

-- ---------------------------------------------------------------------
-- Blocage des connexions : 5 échecs, puis refus pendant 15 minutes
-- ---------------------------------------------------------------------
CALL reinitialiserEchecsConnexion('essai.blocage@mail.test');
CALL enregistrerEchecConnexion('essai.blocage@mail.test');
CALL enregistrerEchecConnexion('Essai.Blocage@mail.test');            -- la casse ne change rien
CALL enregistrerEchecConnexion('essai.blocage@mail.test');
CALL enregistrerEchecConnexion('essai.blocage@mail.test');
CALL obtenirUtilisateurParEmail('essai.blocage@mail.test');            -- encore autorisé (4 échecs)
CALL enregistrerEchecConnexion('essai.blocage@mail.test');
CALL obtenirUtilisateurParEmail('essai.blocage@mail.test');            -- ERREUR ATTENDUE : trop de tentatives
SELECT nb_echecs, bloque_jusqu > NOW() AS bloque FROM tentatives_connexion WHERE email = 'essai.blocage@mail.test';
CALL reinitialiserEchecsConnexion('essai.blocage@mail.test');          -- une connexion réussie remet à zéro
CALL obtenirUtilisateurParEmail('essai.blocage@mail.test');            -- plus de blocage (aucun compte : 0 ligne)

-- ---------------------------------------------------------------------
-- Dossier fournisseur : pièces justificatives, décision, relance par curseur
-- ---------------------------------------------------------------------
SET @u = REPLACE(UUID(), '-', '');                                   -- nom unique : le test peut être relancé
CALL inscrireFournisseur('Test', 'Dossier', CONCAT('dossier.', @u, '@mail.test'), 'x',
                         CONCAT('Boutique essai ', @u), 'Une présentation assez longue pour le test.', @f);
SELECT piecesManquantes(@f) AS manque_au_depart;                       -- les deux pièces
CALL deciderFournisseur(@f, TRUE);                                     -- ERREUR ATTENDUE : dossier incomplet

-- un PNG de 1 pixel, en base64
SET @png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
CALL deposerJustificatif(@f, 'permis', 'x.png', 'image/png', @png);    -- ERREUR ATTENDUE : type de pièce inconnu
CALL deposerJustificatif(@f, 'kbis', 'x.exe', 'application/x-msdownload', @png);   -- ERREUR ATTENDUE : format refusé
CALL deposerJustificatif(@f, 'kbis', 'x.png', 'image/png', '');        -- ERREUR ATTENDUE : fichier vide
CALL deposerJustificatif(@f, 'kbis', 'kbis.png', 'image/png', @png);
SELECT piecesManquantes(@f) AS manque_apres_kbis;                      -- la pièce d'identité
SELECT type, nom_fichier, taille, LEFT(empreinte, 16) AS empreinte FROM v_justificatifs WHERE id_fournisseur = @f;

-- relance : une seule fois dans le délai
CALL relancerDossiersIncomplets(3);                                    -- 0 : dossiers récents, rien à relancer
CALL relancerDossiersIncomplets(0);                                    -- un message par dossier incomplet (ce fournisseur, Hugo)
CALL relancerDossiersIncomplets(1);                                    -- 0 : ils viennent d'être relancés
CALL notificationsAEnvoyer(10);
CALL marquerNotification((SELECT MIN(id_notification) FROM notifications WHERE statut = 'a_envoyer'), TRUE);
SELECT id_notification, statut, tentatives FROM notifications ORDER BY id_notification DESC LIMIT 3;
CALL relancerDossiersIncomplets(-1);                                   -- ERREUR ATTENDUE : délai négatif

CALL deposerJustificatif(@f, 'identite', 'identite.png', 'image/png', @png);
SELECT piecesManquantes(@f) AS manque_apres_identite;                  -- NULL : dossier complet
CALL deciderFournisseur(@f, TRUE);                                     -- accepté

-- ---------------------------------------------------------------------
-- Journal d'audit : alimenté par les triggers
-- ---------------------------------------------------------------------
UPDATE produits SET prix = prix + 1 WHERE id_produit = 2;
UPDATE produits SET prix = prix - 1 WHERE id_produit = 2;
SELECT date_evenement, compte, action, cible, id_cible, details FROM v_journal_audit ORDER BY id_audit DESC LIMIT 8;
