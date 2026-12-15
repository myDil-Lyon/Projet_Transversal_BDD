# Le code côté serveur, fichier par fichier

Ce document explique tout ce qui tourne côté serveur dans **Comptoir** : la base MySQL, l'application PHP, Docker et la sauvegarde. Les vues, le CSS et le JavaScript sont expliqués dans [07_code_front.md](07_code_front.md).

## Vue d'ensemble

### Le découpage MVC

| Rôle | Ce qu'il fait | Où |
|---|---|---|
| **Contrôleur** | reçoit la demande, vérifie les droits, choisit quoi faire | `src/Controllers/` |
| **Modèle** | représente les objets métier et parle à la base | `src/Models/` |
| **Vue** | fabrique le HTML | `views/` |

Sous les trois, le **noyau** (`src/Core/`) fournit les outils communs, et **MySQL** porte les règles de gestion.

### Le trajet d'une requête

```
Navigateur → Apache (.htaccess) → public/index.php → Router → Contrôleur
          → Modèle → Database (PDO) → MySQL (procédure, triggers) → Vue (HTML)
```

### L'exemple à connaître : passer une commande

Une **procédure stockée** est un programme enregistré dans MySQL, lancé avec `CALL`. Un **trigger** est un programme que MySQL lance seul quand une ligne est ajoutée ou modifiée.

1. Le panier vit dans le navigateur. Le panneau panier envoie `POST /commande` avec un champ **JSON**, par exemple `[{"id_produit":3,"quantite":2}]`.
2. `CommandeController::recevoirPanier` vérifie le jeton CSRF, contrôle le panier (`Panier::depuisJson`), le range en session.
3. `validation` exige une connexion, puis affiche les articles et le formulaire d'adresse.
4. `passer` appelle `Commande::passerCommande` : PDO exécute `CALL passerCommande(?, ?, ?, ?, ?, @sortie)` avec le compte `app_client`.
5. La procédure ouvre une **transaction** (tout réussit, ou rien). Elle crée la commande, ses lignes et sa livraison.
6. Pour chaque ligne, les triggers vérifient le stock, recopient le prix, diminuent le stock et recalculent le total.
7. `COMMIT` si tout va bien ; `ROLLBACK` si un article manque, et le message remonte à l'écran.

**À savoir dire :** le navigateur n'envoie que des identifiants et des quantités. Les prix sont relus dans la base.

---

## database/ : la base MySQL

Docker exécute les fichiers dans l'ordre alphabétique au **premier** démarrage. Le dossier `tests/` n'est pas exécuté.

### [00_database.sql](../database/00_database.sql)

Crée la base `ecommerce` en `utf8mb4` (accents et symboles), avec une collation qui ignore majuscules et accents dans les comparaisons.

### [01_schema.sql](../database/01_schema.sql)

Crée les **12 tables** (8 métier et 4 techniques : pièces justificatives, notifications, journal d'audit, tentatives de connexion) et leurs contraintes.

| Table | À retenir |
|---|---|
| `utilisateurs` | e-mail unique, mot de passe haché, rôle |
| `categories` | nom unique |
| `produits` | prix et stock non négatifs (`CHECK`) ; `actif` pour retirer de la vente |
| `commandes` | statut ; `montant_total` rempli par trigger |
| `details_commandes` | clé composée (commande, produit) ; quantité et **prix payé** |
| `paiements` | un par commande ; jeton et 4 derniers chiffres seulement |
| `livraisons` | une par commande ; adresse, transporteur, suivi |

**À savoir dire :** `ON DELETE CASCADE` supprime les lignes dépendantes ; `ON DELETE RESTRICT` refuse la suppression (un produit déjà vendu).

### [02_functions.sql](../database/02_functions.sql)

`totalCommande(commande)` : somme des quantités × prix payés. Une **fonction** renvoie une valeur et s'utilise dans une requête.

### [03_procedures.sql](../database/03_procedures.sql)

| Procédure | Ce qu'elle fait |
|---|---|
| `ajouterProduit` | contrôle nom, prix, stock, catégorie ; insère et renvoie l'identifiant |
| `passerCommande` | crée commande, lignes et livraison dans une transaction |
| `enregistrerPaiement` | passe la commande à `payee` puis enregistre le paiement |
| `annulerCommande` | annule la commande **du client**, si elle n'est pas expédiée |
| `mesCommandes` | les commandes du client |
| `detailCommande` | les lignes, après contrôle du propriétaire |
| `expedierCommande` | commande et livraison passent ensemble à `expediee` |
| `confirmerLivraison` | commande et livraison passent ensemble à `livree` |
| `inscrireUtilisateur` | contrôle l'e-mail et le doublon ; crée un compte `client` |
| `obtenirUtilisateurParEmail` | renvoie le compte et l'empreinte du mot de passe |
| `exporterCommandesCSV` | fabrique les lignes du fichier CSV d'une période |

**Vocabulaire :** `SIGNAL SQLSTATE '45000'` lève une erreur volontaire avec un message en français. `OUT` renvoie une valeur. `RESIGNAL` renvoie l'erreur après le `ROLLBACK`.

**À savoir dire :**
- **Injection SQL** (une saisie exécutée comme du SQL) : les paramètres sont typés, aucune requête n'est construite en collant une saisie, et PHP utilise des requêtes préparées.
- Le changement de statut se fait avec `UPDATE ... WHERE statut = <état de départ>`. Si aucune ligne n'est touchée (`ROW_COUNT() = 0`), la procédure refuse. C'est ce qui garantit le cycle de vie.
- L'export protège les cellules commençant par `= + - @`, qu'un tableur exécuterait comme des formules.

### [04_triggers.sql](../database/04_triggers.sql)

`NEW` désigne la nouvelle ligne, `OLD` l'ancienne.

| Trigger | Moment | Effet |
|---|---|---|
| `trg_details_before_insert` | avant l'ajout d'une ligne | produit en vente, stock suffisant ; recopie le prix |
| `trg_details_after_insert` | après l'ajout d'une ligne | **met à jour le stock** et le total |
| `trg_commandes_after_update` | après annulation | remet le stock, marque le paiement remboursé |

**À savoir dire :** `FOR UPDATE` **verrouille** la ligne du produit jusqu'à la fin de la transaction : deux clients ne peuvent pas acheter le même dernier article.

### [05_cursors.sql](../database/05_cursors.sql)

Un **curseur** parcourt le résultat d'une requête ligne par ligne.

- `afficherProduitsCategorie` (demandé) : rang, prix formaté, disponibilité (« Rupture », « Stock faible » sous 10, « En stock »).
- `alerteStockFaible(seuil)` (bonus) : produits sous le seuil et quantité à recommander (3 × seuil − stock).

**À savoir dire :** le schéma est `DECLARE`, `OPEN`, `FETCH` en boucle, `CLOSE`. Le gestionnaire `NOT FOUND` indique la dernière ligne. Les résultats sont rangés dans une **table temporaire**, propre à la connexion. Une simple requête `SELECT` ferait souvent le même travail : le curseur répond à la demande du sujet.

### [06_views.sql](../database/06_views.sql)

Une **vue** est une requête enregistrée qui se lit comme une table : `v_catalogue`, `v_categories`, `v_commandes`, `v_details_commandes`, `v_paiements_securises`.

**À savoir dire :** on donne le droit de lire la vue, pas la table. La vue des paiements ne contient ni jeton, ni titulaire, ni numéro.

### [07_roles_grants.sql](../database/07_roles_grants.sql)

Un **rôle** est un paquet de droits. `GRANT` donne, `REVOKE` retire.

| Rôle | Compte | Droits |
|---|---|---|
| `role_client` | `app_client` | lit deux vues, exécute 8 procédures ; **aucune table** |
| `role_admin` | `app_admin` | gère les produits, lit les vues, exécute 5 procédures |
| `role_backup` | `ecommerce_backup` | lecture seule pour la sauvegarde |

**À savoir dire :**
- **Moindre privilège** : si la partie publique du site était compromise, `app_client` ne pourrait lire aucune table.
- Les procédures s'exécutent avec les droits de leur créateur (`SQL SECURITY DEFINER`, la valeur par défaut) : on peut autoriser la procédure sans ouvrir la table.
- `REVOKE DELETE ON produits` : un produit se retire de la vente, il ne se supprime pas.

### [08_seed.sql](../database/08_seed.sql)

10 catégories, 100 produits, 4 comptes et 4 commandes (payée, expédiée, annulée, livrée). Les commandes sont créées par `CALL` : stock et totaux sont donc cohérents, et les règles sont essayées dès l'installation.

### [tests/](../database/tests/)

- [test_scenarios.sql](../database/tests/test_scenarios.sql), avec `root` : les règles de gestion. Les lignes marquées « ERREUR ATTENDUE » doivent échouer.
- [test_privileges.sql](../database/tests/test_privileges.sql), avec `app_client` : tout accès à une table doit être refusé. C'est la démonstration la plus parlante de la sécurité.

---

## public/ : la porte d'entrée

Seul ce dossier est accessible par le web.

- [index.php](../public/index.php) : le **contrôleur frontal**. Il déclare toutes les **routes** (méthode + chemin → contrôleur). La carte du site se lit dans ce seul fichier.
- [.htaccess](../public/.htaccess) : envoie vers `index.php` tout ce qui n'est pas un fichier existant, et ajoute trois en-têtes de sécurité.

## src/ : démarrage et noyau

| Fichier | Rôle | À savoir dire |
|---|---|---|
| [bootstrap.php](../src/bootstrap.php) | autoloader, configuration, session, gestion des erreurs | hors développement, le visiteur ne voit pas le détail technique |
| [helpers.php](../src/helpers.php) | fonctions des vues : `e`, `euros`, `date_fr`, `champ_csrf`, `ancien`, `page_active`, `pluriel` | `e()` protège du **XSS** |
| [Core/Router.php](../src/Core/Router.php) | trouve le contrôleur | `{id}` n'accepte que des chiffres ; 404 ou 405 sinon |
| [Core/Controller.php](../src/Core/Controller.php) | classe mère abstraite : `exigerConnexion`, `exigerAdmin`, `verifierCsrf`, lecture des champs, `tenter` | redirection 303 après un `POST` ; chemins internes seulement |
| [Core/Database.php](../src/Core/Database.php) | les deux connexions **PDO** (client et admin), requêtes préparées | `ATTR_EMULATE_PREPARES => false` : vraies requêtes préparées ; une erreur 45000 devient `ErreurMetier` |
| [Core/Auth.php](../src/Core/Auth.php) | qui est connecté | identifiant de session régénéré à la connexion ; jamais le hash en session |
| [Core/Session.php](../src/Core/Session.php) | session, messages affichés une fois, saisie mémorisée | cookie `HttpOnly` et `SameSite=Lax` |
| [Core/Csrf.php](../src/Core/Csrf.php) | jeton des formulaires | un autre site ne peut pas connaître le jeton |
| [Core/View.php](../src/Core/View.php) | insère la vue dans le gabarit | en-tête et pied de page écrits une seule fois |
| [Core/Config.php](../src/Core/Config.php) | lit les variables d'environnement ou `.env` | les secrets restent hors de Git |
| [Core/ErreurMetier.php](../src/Core/ErreurMetier.php) | erreur d'une règle de gestion | son message est montré à l'utilisateur |

## src/Controllers/ : les contrôleurs

Tous héritent de `Controller`. Chaque action en `POST` vérifie le jeton CSRF.

| Fichier | Actions | À savoir dire |
|---|---|---|
| [AuthController](../src/Controllers/AuthController.php) | connexion, inscription, déconnexion | même message si l'e-mail ou le mot de passe est faux |
| [CatalogueController](../src/Controllers/CatalogueController.php) | accueil, catégorie, produit, crédits photos | aucune connexion requise ; la catégorie utilise le curseur |
| [CommandeController](../src/Controllers/CommandeController.php) | panier → adresse → commande → paiement | changer le numéro dans l'URL donne « introuvable » |
| [CompteController](../src/Controllers/CompteController.php) | mes commandes, détail, annulation | l'identifiant du client vient **toujours de la session** |
| [Admin/CommandeController](../src/Controllers/Admin/CommandeController.php) | liste, fiche, expédier, livrer, export CSV | le **BOM** en début de CSV garde les accents dans Excel |
| [Admin/ProduitController](../src/Controllers/Admin/ProduitController.php) | liste, ajout, modification, retrait de la vente | affiche l'alerte de stock (seuil 10) |

## src/Models/ : les classes métier

Un modèle est un objet construit à partir d'une ligne renvoyée par MySQL. Les méthodes portent le nom des procédures.

| Fichier | Contenu | À savoir dire |
|---|---|---|
| [Entite](../src/Models/Entite.php) | classe mère | objet en **lecture seule** : on modifie par une méthode métier |
| [Utilisateur](../src/Models/Utilisateur.php) | `inscrireUtilisateur`, `authentifier` | `password_hash` / `password_verify` ; 8 caractères avec lettre et chiffre |
| [Categorie](../src/Models/Categorie.php) | `toutes`, `trouver`, `afficherProduitsCategorie` | |
| [Produit](../src/Models/Produit.php) | lecture, `ajouterProduit`, `modifier`, `definirActif`, `alerteStockFaible` | le public lit la vue, l'admin lit la table |
| [Panier](../src/Models/Panier.php) | panier reçu du navigateur (50 lignes, 99 exemplaires) | pas de table panier ; on ne garde que des entiers valides |
| [Commande](../src/Models/Commande.php) | `passerCommande`, `payer`, `annulerCommande`, `expedierCommande`, `exporterCommandesCSV` | |
| [LigneCommande](../src/Models/LigneCommande.php) | quantité, prix payé, sous-total | |
| [Paiement](../src/Models/Paiement.php) | `enregistrerPaiement`, `pourCommande` | lecture par la vue masquée seulement |
| [Livraison](../src/Models/Livraison.php) | statut, transporteur, suivi | |
| [PrestatairePaiementSimule](../src/Models/PrestatairePaiementSimule.php) | imite Stripe ou PayPal : renvoie un jeton | **dire au jury que le paiement est simulé** |
| Énumérations : [Role](../src/Models/Role.php), [StatutCommande](../src/Models/StatutCommande.php), [StatutLivraison](../src/Models/StatutLivraison.php), [StatutPaiement](../src/Models/StatutPaiement.php), [MethodePaiement](../src/Models/MethodePaiement.php) | listes fermées de valeurs | reprennent les `ENUM` de MySQL, avec un libellé français |

---

## Docker, configuration et sauvegarde

| Fichier | Rôle | À savoir dire |
|---|---|---|
| [docker-compose.yml](../docker-compose.yml) | trois services : MySQL (port 3307), site (8080), phpMyAdmin (8081) | un script SQL modifié n'est pris en compte qu'après `docker compose down -v`, qui **efface les données** |
| [docker/php/Dockerfile](../docker/php/Dockerfile) | image PHP 8.4 + Apache, extension `pdo_mysql` | seul `public/` est servi |
| [.env.example](../.env.example) | modèle du fichier `.env` | `.env` contient les secrets et n'est pas versionné |
| [scripts/backup.sh](../scripts/backup.sh) | sauvegarde : `mysqldump`, compression, vérification, rotation sur 7 jours | à planifier avec `cron` à 2 h du matin ; la planification s'installe à la main |
