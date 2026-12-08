-- =====================================================================
-- Test des privilèges : à lancer AVEC LE COMPTE app_client
--   docker exec -i ecommerce-db mysql -uapp_client -pclient_dev_password --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_privileges.sql
-- =====================================================================

SELECT '[OK attendu] lecture du catalogue via la vue' AS test;
SELECT COUNT(*) AS nb_produits FROM v_catalogue;

SELECT '[OK attendu] procédure autorisée' AS test;
CALL mesCommandes(2);
CALL rechercherProduits('lampe');

SELECT '[KO attendu] lecture directe du carnet d''adresses' AS test;
SELECT * FROM utilisateurs_adresses;

SELECT '[KO attendu] lecture directe de la table utilisateurs' AS test;
SELECT email, mot_de_passe_hash FROM utilisateurs;

SELECT '[KO attendu] lecture des paiements' AS test;
SELECT * FROM paiements;

SELECT '[KO attendu] modification directe du stock' AS test;
UPDATE produits SET stock = 9999 WHERE id_produit = 1;

SELECT '[KO attendu] procédure réservée aux admins' AS test;
CALL ajouterProduit(1, 'Pirate', NULL, 1, 1, NULL, @x);

SELECT '[OK attendu] injection SQL : 0 ligne, le paramètre est traité comme une simple valeur' AS test;
CALL obtenirUtilisateurParEmail(''' OR ''1''=''1');
