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
