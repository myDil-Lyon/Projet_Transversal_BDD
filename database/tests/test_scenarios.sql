-- =====================================================================
-- Scénarios de test de la base (à lancer avec root, sur une base de dev)
--   docker exec -i ecommerce-db mysql -uroot -p<mdp> --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_scenarios.sql
-- --force : on continue après les erreurs ATTENDUES (lignes « [KO attendu] »).
-- =====================================================================
USE ecommerce;

SELECT '=== 1. ajouterProduit ===' AS test;
CALL ajouterProduit(2, 'Produit de test', 'Créé par les tests', 10.00, 5, NULL, @id_test);
SELECT @id_test AS id_cree, nom, prix, stock FROM produits WHERE id_produit = @id_test;
SELECT '[KO attendu] prix négatif' AS test;
CALL ajouterProduit(2, 'Produit invalide', NULL, -1, 5, NULL, @x);
SELECT '[KO attendu] catégorie inexistante' AS test;
CALL ajouterProduit(999, 'Produit invalide', NULL, 1, 5, NULL, @x);

SELECT '=== 2. passerCommande + trigger stock ===' AS test;
SELECT stockDisponible(@id_test) AS stock_avant;
CALL passerCommande(3, 3, CONCAT('[{"id_produit": ', @id_test, ', "quantite": 2}]'), @cmd);
SELECT stockDisponible(@id_test) AS stock_apres_attendu_3, totalCommande(@cmd) AS total_attendu_20;

SELECT '[KO attendu] stock insuffisant => ROLLBACK de toute la commande' AS test;
SELECT COUNT(*) INTO @nb_avant FROM commandes;
CALL passerCommande(3, 3, CONCAT('[{"id_produit": 1, "quantite": 1}, {"id_produit": ', @id_test, ', "quantite": 50}]'), @cmd_ko);
SELECT COUNT(*) - @nb_avant AS commandes_creees_attendu_0, stockDisponible(1) AS stock_produit_1_inchange FROM commandes;

SELECT '[KO attendu] adresse d''un autre client' AS test;
CALL passerCommande(3, 1, '[{"id_produit": 1, "quantite": 1}]', @x);
SELECT '[KO attendu] panier vide' AS test;
CALL passerCommande(3, 3, '[]', @x);

SELECT '=== 3. Annulation => remise en stock ===' AS test;
CALL annulerCommande(@cmd, 3);
SELECT stockDisponible(@id_test) AS stock_attendu_5;
SELECT '[KO attendu] commande déjà annulée' AS test;
UPDATE commandes SET statut = 'payee' WHERE id_commande = @cmd;

SELECT '=== 4. Journal des prix ===' AS test;
UPDATE produits SET prix = 12.50 WHERE id_produit = @id_test;
SELECT ancien_prix, nouveau_prix FROM journal_prix WHERE id_produit = @id_test;

SELECT '[KO attendu] suppression d''un produit déjà commandé' AS test;
DELETE FROM produits WHERE id_produit = @id_test;

SELECT '=== 5. Curseurs ===' AS test;
CALL afficherProduitsCategorie(1);
CALL alerteStockFaible(10);
CALL rapportVentesMensuel(YEAR(CURDATE()), MONTH(CURDATE()));

SELECT '=== 6. Export CSV ===' AS test;
CALL exporterCommandesCSV(CURDATE() - INTERVAL 30 DAY, CURDATE());

SELECT '=== 7. Vue paiements masqués ===' AS test;
SELECT * FROM v_paiements_securises;

-- Nettoyage
UPDATE produits SET actif = FALSE WHERE id_produit = @id_test;
