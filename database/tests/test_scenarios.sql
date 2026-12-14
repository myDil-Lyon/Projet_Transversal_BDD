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
CALL enregistrerPaiement(@cmd2, 'carte', 'tok_test', '1111', 'Alice Martin', NULL);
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

SELECT '=== 13. Espace client : profil et mot de passe ===' AS test;
CALL modifierProfil(3, 'Benali', 'Karim', '06 11 22 33 44');
SELECT nom, prenom, telephone AS telephone_modifie FROM v_utilisateurs WHERE id_utilisateur = 3;
SELECT '[KO attendu] prénom vide' AS test;
CALL modifierProfil(3, 'Benali', '  ', NULL);
SELECT '[KO attendu] téléphone invalide' AS test;
CALL modifierProfil(3, 'Benali', 'Karim', 'abc');
SELECT '[KO attendu] mot de passe envoyé en clair' AS test;
CALL changerMotDePasse(3, 'motdepasse123');
CALL changerMotDePasse(3, '$2y$12$R3BLl.8yBGU/0u1nmfADQeEvSKGZY2nkqMJfqUnPYb.0rNGAr5Tj.');
SELECT 'mot de passe haché accepté' AS test;

SELECT '=== 14. Adresse par défaut : une seule par client ===' AS test;
CALL ajouterAdresse(3, 'Travail', '8 quai Perrache', '69002', 'Lyon', NULL, @adr_karim);
CALL definirAdresseParDefaut(3, @adr_karim);
CALL mesAdresses(3);
SELECT SUM(par_defaut) AS nb_adresses_par_defaut_attendu_1 FROM utilisateurs_adresses WHERE id_utilisateur = 3;
SELECT '[KO attendu] adresse absente du carnet' AS test;
CALL definirAdresseParDefaut(3, 2);

SELECT '=== 15. Réapprovisionnement et prix par procédure ===' AS test;
SELECT stock INTO @stock_avant FROM produits WHERE id_produit = @id_test;
CALL reapprovisionnerProduit(@id_test, 10, 'Livraison fournisseur');
SELECT stock - @stock_avant AS ajout_attendu_10 FROM produits WHERE id_produit = @id_test;
SELECT type_modification, ancienne_valeur, nouvelle_valeur, motif AS motif_attendu
  FROM historique_produits WHERE id_produit = @id_test ORDER BY id_historique DESC LIMIT 1;
SELECT '[KO attendu] quantité nulle' AS test;
CALL reapprovisionnerProduit(@id_test, 0, NULL);
SELECT '[KO attendu] produit inexistant' AS test;
CALL reapprovisionnerProduit(999999, 5, NULL);
CALL modifierPrix(@id_test, 11.00);
SELECT prix AS nouveau_prix_11 FROM produits WHERE id_produit = @id_test;
SELECT '[KO attendu] prix négatif' AS test;
CALL modifierPrix(@id_test, -5);

SELECT '=== 16. Avis clients : seulement sur un produit reçu ===' AS test;
SELECT '[KO attendu] Karim n''a pas reçu le produit 1' AS test;
CALL donnerAvis(3, 1, 5, 'Super');
SELECT 'Alice a reçu le produit 2 (commande livrée en section 8)' AS test;
CALL donnerAvis(2, 2, 3, 'Correct');
CALL donnerAvis(2, 2, 4, 'Finalement très bien');
SELECT COUNT(*) AS nb_avis_attendu_1, MAX(note) AS note_remplacee_4 FROM avis WHERE id_utilisateur = 2 AND id_produit = 2;
CALL avisProduit(2);
SELECT noteMoyenne(2) AS moyenne_4_0, noteMoyenne(1) AS sans_avis_null;
SELECT '[KO attendu] note hors de 1 à 5' AS test;
CALL donnerAvis(2, 2, 6, NULL);

SELECT '=== 17. Annulation automatique des commandes impayées ===' AS test;
CALL passerCommande(3, 3, '[{"id_produit": 4, "quantite": 2}]', @cmd_impayee);
SELECT stock INTO @stock_p4 FROM produits WHERE id_produit = 4;
-- on vieillit la commande de 49 h pour simuler l'oubli du client
UPDATE commandes SET date_commande = NOW(6) - INTERVAL 49 HOUR WHERE id_commande = @cmd_impayee;
CALL annulerCommandesImpayees(48);
SELECT c.statut AS statut_attendu_annulee, p.stock - @stock_p4 AS stock_rendu_attendu_2
  FROM commandes c, produits p WHERE c.id_commande = @cmd_impayee AND p.id_produit = 4;
SELECT event_name, status, CONCAT(interval_value, ' ', interval_field) AS frequence
  FROM information_schema.events WHERE event_schema = 'ecommerce';
SELECT '[KO attendu] délai invalide' AS test;
CALL annulerCommandesImpayees(0);

SELECT '=== 18. Tableau de bord administrateur ===' AS test;
CALL tableauDeBord();

SELECT '=== 19. Blocage après 5 connexions ratées (RG23) ===' AS test;
CALL enregistrerEchecConnexion('karim.benali@mail.test');
CALL enregistrerEchecConnexion('karim.benali@mail.test');
CALL enregistrerEchecConnexion('karim.benali@mail.test');
CALL enregistrerEchecConnexion('karim.benali@mail.test');
SELECT tentatives_echec AS echecs_attendu_4, verrouille_jusqua IS NULL AS pas_encore_bloque_attendu_1
  FROM utilisateurs WHERE id_utilisateur = 3;
CALL enregistrerEchecConnexion('karim.benali@mail.test');
CALL obtenirUtilisateurParEmail('karim.benali@mail.test');
SELECT 'minutes_blocage attendu : 15 (voir la colonne ci-dessus)' AS test;
SELECT 'Un e-mail inconnu ne provoque aucune erreur' AS test;
CALL enregistrerEchecConnexion('inconnu@mail.test');
SELECT 'Blocage terminé : le compteur repart de 1' AS test;
UPDATE utilisateurs SET verrouille_jusqua = NOW() - INTERVAL 1 MINUTE WHERE id_utilisateur = 3;
CALL enregistrerEchecConnexion('karim.benali@mail.test');
SELECT tentatives_echec AS echecs_attendu_1, verrouille_jusqua IS NULL AS non_bloque_attendu_1
  FROM utilisateurs WHERE id_utilisateur = 3;
SELECT 'Connexion réussie : remise à zéro' AS test;
CALL reinitialiserEchecsConnexion(3);
SELECT tentatives_echec AS echecs_attendu_0, verrouille_jusqua IS NULL AS non_bloque_attendu_1
  FROM utilisateurs WHERE id_utilisateur = 3;

-- Nettoyage
UPDATE produits SET actif = FALSE WHERE id_produit = @id_test;
