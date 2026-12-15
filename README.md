# Système de gestion des commandes en ligne

Projet transversal : site e-commerce de 10 catégories et 100 produits.

**Stack**
- Base de données : MySQL 8.4
- Backend : PHP 8.4 en MVC, sans framework
- Frontend : HTML, CSS et JavaScript natif
- Déploiement : Oracle Cloud (Always Free), site en ligne sur https://88-96-61-243.sslip.io

## Site en ligne

Adresse : **https://88-96-61-243.sslip.io** (HTTPS ; http://88.96.61.243 y renvoie).

Les comptes ont les mêmes e-mails qu'en local, mais **des mots de passe différents, qui ne sont pas dans ce dépôt**. Ils sont dans le fichier `identifiants.txt` (gardé hors de git), à demander à Christian.

1. Ouvrir https://88-96-61-243.sslip.io/connexion.
2. E-mail : `admin@boutique.test` (administrateur) ou `alice.martin@mail.test` (client).
3. Coller le mot de passe du fichier, après avoir effacé celui que le navigateur aurait rempli tout seul.
4. Pour l'administrateur, cliquer sur **Administration** en haut de la page.

Installation et vérifications : [docs/10_deploiement.md](docs/10_deploiement.md).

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

Ces mots de passe ne valent qu'en local (`localhost:8080`), pas sur le site en ligne :

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | admin@boutique.test | Admin123! |
| Client | alice.martin@mail.test | Client123! |
| Client | karim.benali@mail.test | Client123! |
| Client | sofia.martin@mail.test | Client123! |
| Fournisseur (boutique approuvée) | nadia.durand@mail.test | Client123! |
| Fournisseur (demande en attente) | hugo.petit@mail.test | Client123! |

## Fonctionnalités

| Visiteur | Client | Fournisseur | Administrateur |
|---|---|---|---|
| Catalogue par catégorie, filtre et tri, fiche produit, panier, inscription, connexion, demande de boutique | Commande avec adresse de livraison, paiement simulé, suivi, annulation | Dépôt de ses pièces justificatives, ajout et modification de ses produits, soumis à validation | Ajout et modification de produits, retrait de la vente, alerte de stock, commandes, expédition, livraison, export CSV, invitation des fournisseurs, validation des boutiques et des produits, consultation des pièces, journal d'audit |

Tous les comptes modifient leurs informations et leur mot de passe sur la page Paramètres. Détails du rôle fournisseur : [docs/11_fournisseurs.md](docs/11_fournisseurs.md).

## Structure

```
database/           Scripts SQL, exécutés dans l'ordre
  00_database.sql     création de la base (utf8mb4)
  01_schema.sql       12 tables (8 métier, 4 techniques), clés étrangères, contraintes CHECK
  02_functions.sql    totalCommande
  03_procedures.sql   35 procédures : produit, commande, paiement, livraison, comptes, fournisseurs, justificatifs, export CSV
  04_triggers.sql     7 triggers : contrôle du stock, mise à jour du stock, annulation, 4 d'audit
  05_cursors.sql      afficherProduitsCategorie, alerteStockFaible
  06_views.sql        8 vues (dont les paiements masqués et le journal d'audit)
  07_roles_grants.sql rôles admin / client / fournisseur / backup / notifications, GRANT et REVOKE
  08_seed.sql         10 catégories, 100 produits, comptes et commandes de démonstration
  tests/              scénarios de test SQL (règles et privilèges)
docker/php/         image PHP-Apache
public/             racine web : index.php (liste des routes), CSS, JS, images
src/Core/           connexion PDO, routeur, session, protection CSRF, rendu
src/Controllers/    contrôleurs
src/Models/         classes métier (procédures et vues MySQL)
views/              gabarits HTML
scripts/backup.sh   sauvegarde quotidienne (mysqldump, gzip, rotation sur 7 jours)
docs/               conception, explication du code, captures, tests, soutenance
```

## Correspondance avec le cahier des charges

| Étape | Réalisation |
|---|---|
| 1. Analyse | Règles de gestion et cas d'utilisation (`docs/01_MCD.md`, `docs/04_UML.md`) |
| 2-3. Modélisation et création | `01_schema.sql` : utilisateurs, fournisseurs, categories, produits, commandes, details_commandes, paiements, livraisons |
| 4. Procédures et fonction | `ajouterProduit`, `passerCommande` (transaction, panier JSON), `totalCommande`, et les procédures du paiement, de la livraison et des comptes |
| 5. Trigger | mise à jour du stock à la commande, contrôle du stock avec verrou, remise en stock à l'annulation |
| 6. Curseur | `afficherProduitsCategorie`, `alerteStockFaible` et `relancerDossiersIncomplets` (relance par e-mail des dossiers fournisseurs incomplets) |
| 7. Rôles et privilèges | `role_admin`, `role_client`, `role_fournisseur`, `role_backup`, GRANT et REVOKE |
| 8. Sécurité | aucun accès des clients ni des fournisseurs aux tables, vue `v_paiements_securises`, requêtes préparées, mots de passe hachés, jeton CSRF, pièces justificatives obligatoires, journal d'audit, blocage après 5 échecs de connexion, index (`docs/12_securite_procedures_et_sauvegarde.md`) |
| 9. Export CSV | `exporterCommandesCSV`, bouton dans l'administration |
| 10. Sauvegardes | `scripts/backup.sh` lancé par cron, et copie chiffrée hors serveur par un agent Python sur GitHub Actions (`scripts/sauvegarde_github.py`) |
| 11. Front-end | PHP (MVC, orienté objet), HTML, CSS, JavaScript |
| 12. Tests et déploiement | `database/tests/`, `docs/09_tests.md` ; déploiement : `compose.prod.yml`, `docs/10_deploiement.md` |

Une version plus complète (avis, carnet d'adresses, tableau de bord, rapports…) est conservée sur la branche `version-complete`.

## Tests

```bash
# Règles de gestion (procédures, triggers, curseurs, export)
docker exec -i ecommerce-db mysql -uroot -proot_dev_password --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_scenarios.sql

# Privilèges, exécutés avec le compte app_client : les lignes « ERREUR ATTENDUE » doivent être refusées
docker exec -i ecommerce-db mysql -uapp_client -pclient_dev_password --default-character-set=utf8mb4 -t --force ecommerce < database/tests/test_privileges.sql

# Sauvegarde
DOCKER_CONTAINER=ecommerce-db ./scripts/backup.sh
```

## Sécurité : avant toute mise en production

- Changer tous les mots de passe de développement (`ALTER USER ...`).
- Ne publier aucun port MySQL ; si PHP et MySQL sont sur la même machine sans Docker, remplacer l'hôte `'%'` par `'localhost'` pour les comptes `app_*`.
- Ne jamais commiter le fichier `.env`.
