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

SELECT '=== 2. rechercherProduits ===' AS test;
CALL rechercherProduits('casque');
SELECT '[KO attendu] recherche trop courte' AS test;
CALL rechercherProduits('a');

SELECT '=== 3. passerCommande + trigger stock ===' AS test;
SELECT stockDisponible(@id_test) AS stock_avant;
CALL passerCommande(3, 3, CONCAT('[{"id_produit": ', @id_test, ', "quantite": 2}]'), @cmd);
SELECT stockDisponible(@id_test) AS stock_apres_attendu_3, totalCommande(@cmd) AS total_attendu_20;

SELECT '[KO attendu] stock insuffisant => ROLLBACK de toute la commande' AS test;
SELECT COUNT(*) INTO @nb_avant FROM commandes;
CALL passerCommande(3, 3, CONCAT('[{"id_produit": 1, "quantite": 1}, {"id_produit": ', @id_test, ', "quantite": 50}]'), @cmd_ko);
SELECT COUNT(*) - @nb_avant AS commandes_creees_attendu_0, stockDisponible(1) AS stock_produit_1_inchange FROM commandes;

SELECT '[KO attendu] adresse d''un autre client' AS test;
CALL passerCommande(3, 2, '[{"id_produit": 1, "quantite": 1}]', @x);
SELECT '[KO attendu] panier vide' AS test;
CALL passerCommande(3, 3, '[]', @x);

SELECT '=== 4. Prix = attribut du produit, retrouvé à la date de la commande ===' AS test;
UPDATE produits SET prix = 12.50 WHERE id_produit = @id_test;
SELECT prix AS prix_actuel_12_50, totalCommande(@cmd) AS total_toujours_20 FROM produits WHERE id_produit = @id_test;
SELECT produit, quantite, prix_unitaire AS prix_paye_10, sous_total FROM v_details_commandes WHERE id_commande = @cmd;

SELECT '=== 5. Historique unique des produits (stock et prix) ===' AS test;
SELECT type_modification, ancienne_valeur, nouvelle_valeur, motif
  FROM historique_produits WHERE id_produit = @id_test ORDER BY id_historique;

SELECT '=== 6. Cycle de vie : transitions contrôlées ===' AS test;
SELECT '[KO attendu] en_attente → livree interdit' AS test;
UPDATE commandes SET statut = 'livree' WHERE id_commande = @cmd;
SELECT '[KO attendu] expédier une commande non payée' AS test;
CALL expedierCommande(@cmd, 'Colissimo', 'TEST000');

SELECT '=== 7. Annulation => remise en stock ===' AS test;
CALL annulerCommande(@cmd, 3);
SELECT stockDisponible(@id_test) AS stock_attendu_5;
SELECT '[KO attendu] commande déjà annulée' AS test;
UPDATE commandes SET statut = 'payee' WHERE id_commande = @cmd;

SELECT '=== 8. Expédition puis livraison : commande et livraison synchronisées ===' AS test;
CALL passerCommande(2, 1, '[{"id_produit": 2, "quantite": 1}]', @cmd2);
CALL enregistrerPaiement(@cmd2, 'carte', 'tok_test', '1111', 'Alice Martin');
CALL expedierCommande(@cmd2, 'Chronopost', 'XY123456');
SELECT c.statut AS commande_expediee, l.statut AS livraison_expediee, l.transporteur
  FROM commandes c JOIN livraisons l ON l.id_commande = c.id_commande WHERE c.id_commande = @cmd2;
CALL confirmerLivraison(@cmd2);
SELECT c.statut AS commande_livree, l.statut AS livraison_livree
  FROM commandes c JOIN livraisons l ON l.id_commande = c.id_commande WHERE c.id_commande = @cmd2;

SELECT '=== 9. Adresses partagées entre clients (n-n) ===' AS test;
SELECT a.id_adresse, a.rue, COUNT(ua.id_utilisateur) AS nb_clients
  FROM adresses a LEFT JOIN utilisateurs_adresses ua ON ua.id_adresse = a.id_adresse
 GROUP BY a.id_adresse, a.rue;
SELECT 'Karim ajoute la même adresse qu''Alice : pas de doublon' AS test;
SELECT COUNT(*) INTO @nb_adresses FROM adresses;
CALL ajouterAdresse(3, 'Amis', '12 rue de la République', '69002', 'Lyon', NULL, @adr);
SELECT @adr AS id_attendu_1, COUNT(*) - @nb_adresses AS nouvelles_adresses_attendu_0 FROM adresses;
SELECT '[KO attendu] adresse déjà dans le carnet' AS test;
CALL ajouterAdresse(3, 'Amis', '12 rue de la République', '69002', 'Lyon', NULL, @adr);
SELECT 'Karim retire son adresse : elle reste en base' AS test;
CALL retirerAdresse(3, 1);
CALL mesAdresses(3);
SELECT 'L''adresse 2 n''a plus aucun client après retrait par Alice (cardinalité 0)' AS test;
CALL retirerAdresse(2, 2);
SELECT a.id_adresse, COUNT(ua.id_utilisateur) AS nb_clients_attendu_0,
       (SELECT COUNT(*) FROM commandes c WHERE c.id_adresse_livraison = a.id_adresse) AS commandes_livrees
  FROM adresses a LEFT JOIN utilisateurs_adresses ua ON ua.id_adresse = a.id_adresse
 WHERE a.id_adresse = 2 GROUP BY a.id_adresse;
SELECT '[KO attendu] retirer une adresse qui n''est pas dans le carnet' AS test;
CALL retirerAdresse(3, 2);

SELECT '[KO attendu] suppression d''un produit déjà commandé' AS test;
DELETE FROM produits WHERE id_produit = @id_test;

SELECT '=== 10. Curseurs ===' AS test;
CALL afficherProduitsCategorie(1);
CALL alerteStockFaible(10);
CALL rapportVentesMensuel(YEAR(CURDATE()), MONTH(CURDATE()));

SELECT '=== 11. Export CSV ===' AS test;
CALL exporterCommandesCSV(CURDATE() - INTERVAL 30 DAY, CURDATE());

SELECT '=== 12. Vue paiements masqués ===' AS test;
SELECT * FROM v_paiements_securises;

-- Nettoyage
UPDATE produits SET actif = FALSE WHERE id_produit = @id_test;
