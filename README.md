# Système de gestion des commandes en ligne

Projet transversal : site e-commerce de 10 catégories et 100 produits.

**Stack**
- Base de données : MySQL 8.4
- Backend : PHP 8.4 en MVC, sans framework
- Frontend : HTML, CSS et JavaScript natif
- Déploiement : Oracle Cloud (Always Free)

## Démarrage rapide (développement)

Prérequis : Docker Desktop.

```bash
cp .env.example .env
docker compose up -d --build
```

| Service | URL |
|---|---|
| Site | http://localhost:8080 |
| phpMyAdmin | http://localhost:8081 (root / valeur de `MYSQL_ROOT_PASSWORD`) |
| MySQL | `localhost:3307` |

Au premier démarrage, MySQL exécute dans l'ordre les scripts de `database/` : création de la base, schéma, routines, triggers, vues, rôles, puis données de test.

Pour **réinitialiser la base** et relancer tous les scripts :

```bash
docker compose down -v && docker compose up -d
```

Comptes de démonstration :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | admin@boutique.test | Admin123! |
| Client | alice.martin@mail.test | Client123! |
| Client | karim.benali@mail.test | Client123! |
| Client | sofia.martin@mail.test | Client123! (partage l'adresse d'Alice) |

## Structure

```
database/           Scripts SQL, exécutés dans l'ordre
  00_database.sql     création de la base (utf8mb4)
  01_schema.sql       11 tables, clés étrangères, contraintes CHECK
  02_functions.sql    prixALaDate, totalCommande, stockDisponible, nbCommandesClient, noteMoyenne
  03_procedures.sql   catalogue, commandes, paiement, expédition, comptes, adresses, avis, tableau de bord, export CSV
  04_triggers.sql     stock, cycle de vie des commandes, historique, avis
  05_cursors.sql      afficherProduitsCategorie, alerteStockFaible, rapportVentesMensuel
  06_views.sql        vues de sécurité (paiements masqués, utilisateurs sans hash)
  07_roles_grants.sql rôles admin / client / backup, GRANT et REVOKE
  08_seed.sql         10 catégories, 100 produits, comptes, commandes et avis de démo
  09_events.sql       annulation automatique des commandes impayées (toutes les heures)
  tests/              scénarios de test SQL (fonctionnels et privilèges)
docker/php/         image PHP-Apache
public/             racine web : index.php (routeur), CSS, JS
src/Core/           Config, Database (PDO), Router, View
src/Controllers/    contrôleurs
src/Models/         accès aux données (vues et procédures)
views/              gabarits HTML
scripts/backup.sh   sauvegarde quotidienne (mysqldump, gzip, rotation sur 7 jours)
docs/               MCD, MLD, dictionnaire de données, UML, maquettes
```

## Correspondance avec le cahier des charges

| Étape | Réalisation |
|---|---|
| 2-3. Modélisation et création | `01_schema.sql` : utilisateurs, adresses, utilisateurs_adresses (adresses partagées, n-n), categories, produits, commandes, details_commandes, paiements, livraisons, historique_produits (historique unique stock et prix), avis (n-n, note de 1 à 5) |
| 4. Procédures et fonctions | `ajouterProduit`, `passerCommande` (transaction, panier JSON), `totalCommande`, et d'autres en bonus : `prixALaDate` (prix payé retrouvé dans l'historique), `expedierCommande`, `confirmerLivraison`, `rechercherProduits`, carnet d'adresses, profil et mot de passe, réapprovisionnement, changement de prix, avis clients, tableau de bord. Événement planifié qui annule les commandes impayées depuis 48 h |
| 5. Triggers | décrémentation du stock à la commande (demandé), plus 6 triggers bonus : contrôle du stock avec verrou, recalcul du total, transitions de statut contrôlées, remise en stock à l'annulation, historique des produits, interdiction de supprimer un produit déjà commandé, avis réservé aux produits reçus |
| 6. Curseurs | `afficherProduitsCategorie` (demandé), plus `alerteStockFaible` et `rapportVentesMensuel` |
| 7. Rôles et privilèges | `role_admin`, `role_client`, `role_backup`. Privilèges au niveau colonne. `REVOKE DELETE` sur les commandes |
| 8. Sécurité | Les clients n'ont **aucun accès direct aux tables** : seulement des vues et des procédures. Vue `v_paiements_securises`. Requêtes préparées partout. Pas de numéro de carte stocké |
| 9. Export CSV | `exporterCommandesCSV` (`INTO OUTFILE`, écrit dans `exports/`) et `rapportDetailsCommandes` (le CSV est généré par PHP) |
| 10. Sauvegardes | `scripts/backup.sh` lancé par cron |

## Tests

```bash
# Scénarios fonctionnels (procédures, triggers, curseurs, export)
docker exec -i ecommerce-db mysql -uroot -proot_dev_password --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_scenarios.sql

# Privilèges, exécutés avec le compte app_client : les lignes « KO attendu » doivent être refusées
docker exec -i ecommerce-db mysql -uapp_client -pclient_dev_password --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_privileges.sql

# Sauvegarde
DOCKER_CONTAINER=ecommerce-db ./scripts/backup.sh
```

## Sécurité : à faire avant la mise en production

- Changer tous les mots de passe de développement (`ALTER USER ...`).
- Remplacer l'hôte `'%'` par `'localhost'` pour les comptes `app_*`.
- Ne jamais commiter le fichier `.env`.
