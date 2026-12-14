# Le code côté serveur, fichier par fichier

Ce document explique tout ce qui tourne côté serveur dans **Comptoir** : la base MySQL, l'application PHP, la configuration Docker et la sauvegarde. Il sert à préparer l'oral. Les vues, le CSS et le JavaScript sont expliqués dans [07_code_front.md](07_code_front.md).

Sommaire : [vue d'ensemble](#vue-densemble) · [database](#database--la-base-mysql) · [database/tests](#databasetests--les-tests-sql) · [public](#public--la-porte-dentrée) · [src](#src--démarrage-et-fonctions-communes) · [src/Core](#srccore--le-noyau) · [src/Controllers](#srccontrollers--les-contrôleurs) · [src/Models](#srcmodels--les-modèles) · [Docker et configuration](#docker-configuration-et-sauvegarde)

---

## Vue d'ensemble

### Le découpage

L'application suit le modèle **MVC** (Modèle, Vue, Contrôleur), c'est-à-dire une séparation en trois rôles :

| Rôle | Ce qu'il fait | Où |
|---|---|---|
| **Contrôleur** | reçoit la demande, vérifie les droits, choisit quoi faire | `src/Controllers/` |
| **Modèle** | représente les objets métier (produit, commande…) et parle à la base | `src/Models/` |
| **Vue** | fabrique le HTML | `views/` |

Sous les trois, le **noyau** (`src/Core/`) fournit les outils communs, et **MySQL** porte une grande partie des règles de gestion.

### Le trajet d'une requête

Une **requête HTTP** est la demande envoyée par le navigateur. Elle a une **méthode** (`GET` pour lire, `POST` pour envoyer un formulaire) et un **chemin** (`/produit/3`).

```
Navigateur
  → Apache (public/.htaccess)
  → public/index.php (liste des routes)
  → Router (choisit le contrôleur)
  → Contrôleur (droits, lecture du formulaire)
  → Modèle
  → Database (PDO)
  → MySQL : procédure, fonctions, triggers
  ← résultat ou erreur
  ← Vue (HTML) ou redirection
```

### Exemple réel : passer une commande

Une **procédure stockée** est un programme enregistré dans MySQL, lancé avec `CALL`. Un **trigger** (déclencheur) est un programme que MySQL lance tout seul quand une ligne est ajoutée, modifiée ou supprimée.

1. Le panier vit dans le navigateur. Le formulaire du panneau panier envoie `POST /commande` avec un champ `panier` au format **JSON** (un texte structuré), par exemple `[{"id_produit":3,"quantite":2}]`.
2. `CommandeController::recevoirPanier` vérifie le jeton CSRF, nettoie le panier avec `Panier::depuisJson`, le range en session, puis redirige vers `/commande/validation`.
3. `validation` exige une connexion (sinon détour par `/connexion`, puis retour), enlève les produits retirés de la vente et affiche les articles et les adresses.
4. Le client choisit une adresse : `POST /commande/validation` appelle `CommandeController::passer`.
5. `passer` appelle `Commande::passerCommande`, qui appelle `Database::appelerAvecSortie` : PDO exécute `CALL passerCommande(?, ?, ?, @sortie)` avec le compte MySQL `app_client`.
6. La procédure contrôle l'utilisateur et l'adresse, puis ouvre une **transaction** (un groupe d'opérations qui réussit en entier ou pas du tout). Elle crée la commande, ses lignes et sa livraison.
7. Pour chaque ligne, les triggers vérifient le stock, le décrémentent, historisent le mouvement et recalculent le total.
8. Si tout va bien : `COMMIT` (validation). Si un article manque : `ROLLBACK` (tout est annulé) et le message d'erreur remonte.
9. PHP lit l'identifiant avec `SELECT @sortie` et redirige vers la page de paiement. En cas d'erreur métier, il revient à la validation avec le message.

**À savoir expliquer :** le navigateur n'envoie que des identifiants et des quantités. Les prix sont relus dans la base : les modifier dans le navigateur n'a aucun effet.

---

## database/ : la base MySQL

Les fichiers sont numérotés parce que Docker les exécute dans l'ordre alphabétique au **premier** démarrage (quand le volume de données est vide). Le sous-dossier `tests/` n'est pas exécuté automatiquement.

### [00_database.sql](../database/00_database.sql)

- **Rôle :** crée la base `ecommerce` si elle n'existe pas.
- **Éléments :** jeu de caractères `utf8mb4` (tout l'Unicode, donc les accents et les symboles) et collation `utf8mb4_0900_ai_ci`. Une **collation** est la règle de comparaison des textes ; `ai_ci` ignore les accents et les majuscules.
- **Travaille avec :** tous les autres scripts, qui commencent par `USE ecommerce`.

### [01_schema.sql](../database/01_schema.sql)

- **Rôle :** crée les 11 tables et leurs **contraintes** (règles que MySQL impose aux données).
- **Vocabulaire :** une **clé primaire** identifie une ligne ; une **clé étrangère** pointe vers une ligne d'une autre table ; `UNIQUE` interdit les doublons ; `CHECK` impose une condition ; un **index** accélère les recherches.

| Table | Contenu et particularité |
|---|---|
| `utilisateurs` | clients et admins ; mot de passe haché ; e-mail unique ; compteur d'échecs et date de blocage |
| `adresses` | adresses seules, uniques sur (rue, code postal, ville, pays) |
| `utilisateurs_adresses` | lien n-n entre clients et adresses, avec libellé et « par défaut » |
| `categories` | nom unique |
| `produits` | prix et stock non négatifs ; `actif` pour retirer de la vente |
| `commandes` | statut, adresse de livraison, `montant_total` tenu par trigger |
| `details_commandes` | lignes de commande (clé : commande + produit), **sans prix** |
| `paiements` | un seul par commande ; jeton et 4 derniers chiffres seulement |
| `livraisons` | une seule par commande ; transporteur et suivi |
| `historique_produits` | tous les changements de stock et de prix |
| `avis` | un seul avis par client et par produit (clé composée), note de 1 à 5 |

- **Travaille avec :** tous les scripts suivants.
- **À savoir expliquer :**
  - Le prix n'est pas recopié dans les lignes de commande : c'est un attribut du produit. On retrouve le prix payé grâce à l'historique (`prixALaDate`). D'où la précision à la microseconde (`DATETIME(6)`) des dates.
  - `ON DELETE CASCADE` supprime les lignes dépendantes (les détails d'une commande) ; `ON DELETE RESTRICT` refuse la suppression (un produit déjà commandé).
  - Aucune colonne ne permet de stocker un numéro de carte complet ni un cryptogramme.

### [02_functions.sql](../database/02_functions.sql)

- **Rôle :** les **fonctions**, qui renvoient une valeur et s'utilisent à l'intérieur d'une requête.
- **Éléments :**
  - `prixALaDate(produit, date)` : cherche le premier changement de prix **après** la date et prend son ancienne valeur ; s'il n'y en a pas, prend le prix actuel.
  - `totalCommande(commande)` : somme des quantités × prix à la date de la commande.
  - `stockDisponible(produit)` : le stock, ou -1 si le produit n'existe pas.
  - `nbCommandesClient(client)` : commandes non annulées.
  - `noteMoyenne(produit)` : moyenne des avis à une décimale, `NULL` s'il n'y en a aucun.
- **Travaille avec :** les triggers, les procédures, les vues ; `nbCommandesClient` est utilisée par `Utilisateur::tous`.
- **À savoir expliquer :** `prixALaDate` est ce qui permet de changer un prix sans modifier les anciennes factures.

### [03_procedures.sql](../database/03_procedures.sql)

- **Rôle :** les actions métier. PHP les appelle au lieu d'écrire directement dans les tables (en particulier côté client).
- **Vocabulaire :** `SIGNAL SQLSTATE '45000'` lève une erreur volontaire avec un message en français. Un paramètre `OUT` sert à renvoyer une valeur. `RESIGNAL` renvoie l'erreur à l'appelant après le `ROLLBACK`.

| Procédure | Ce qu'elle fait |
|---|---|
| `ajouterProduit` | contrôle nom, prix, stock, catégorie ; insère et renvoie l'identifiant |
| `rechercherProduits` | recherche dans nom, description et catégorie (2 caractères au moins) |
| `passerCommande` | crée commande, lignes et livraison dans une transaction, à partir d'un panier JSON |
| `enregistrerPaiement` | commande `en_attente` seulement ; insère le paiement et passe à `payee` |
| `annulerCommande` | passe à `annulee` ; identifiant client obligatoire sauf pour l'admin |
| `expedierCommande` | commande et livraison passent ensemble à `expediee` |
| `confirmerLivraison` | commande et livraison passent ensemble à `livree` |
| `inscrireUtilisateur` | contrôle l'e-mail et le doublon ; crée un compte `client` |
| `obtenirUtilisateurParEmail` | renvoie le compte actif, son hash et les minutes de blocage restantes |
| `enregistrerEchecConnexion` | compte un échec ; au 5e, bloque 15 minutes |
| `reinitialiserEchecsConnexion` | remet le compteur à zéro |
| `ajouterAdresse` | réutilise une adresse identique ou la crée, puis la lie au client |
| `retirerAdresse` | enlève le lien (pas l'adresse) et choisit une nouvelle adresse par défaut |
| `definirAdresseParDefaut` | une seule adresse par défaut par client |
| `mesAdresses`, `mesCommandes` | listes du client |
| `detailCommande` | lignes d'une commande, après contrôle du propriétaire |
| `monProfil` | profil d'un compte actif, sans le hash |
| `modifierProfil` | nom, prénom, téléphone (format contrôlé) |
| `changerMotDePasse` | accepte seulement une valeur qui ressemble à un hash |
| `reapprovisionnerProduit` | ajoute du stock avec un motif |
| `modifierPrix` | change le prix (l'ancien est historisé par trigger) |
| `tableauDeBord` | chiffre d'affaires du jour et du mois, commandes à traiter, stocks, clients, avis |
| `donnerAvis` | crée l'avis ou remplace le précédent (`ON DUPLICATE KEY UPDATE`) |
| `avisProduit` | avis publics, auteur réduit à « Prénom N. » |
| `annulerCommandesImpayees` | annule les commandes en attente depuis plus de N heures |
| `exporterCommandesCSV` | MySQL écrit lui-même un fichier CSV (`INTO OUTFILE`) |
| `rapportDetailsCommandes` | renvoie les lignes, PHP fabrique le CSV |

- **Travaille avec :** les modèles PHP, les fonctions, les vues et les triggers.
- **À savoir expliquer :**
  - **Injection SQL** (une saisie qui serait exécutée comme du SQL) : les paramètres sont typés et jamais collés dans une requête à partir d'une saisie. Le seul SQL construit dynamiquement est celui de `exporterCommandesCSV` : le nom du fichier vient de la procédure et les dates passent par des marqueurs `?`.
  - `rechercherProduits` neutralise `%` et `_`, qui sinon joueraient le rôle de jokers dans un `LIKE`.
  - `annulerCommande` et `detailCommande` n'acceptent un identifiant client `NULL` que si la connexion MySQL est `app_admin` ou `root` : un compte client ne peut pas contourner le contrôle.
  - `expedierCommande` met à jour deux tables dans une transaction : les deux statuts restent cohérents.

### [04_triggers.sql](../database/04_triggers.sql)

- **Rôle :** les règles appliquées automatiquement, quel que soit celui qui écrit dans la table. `NEW` désigne la nouvelle ligne, `OLD` l'ancienne.

| Trigger | Moment | Effet |
|---|---|---|
| `trg_details_before_insert` | avant l'ajout d'une ligne | commande modifiable, produit actif, stock suffisant |
| `trg_details_after_insert` | après l'ajout d'une ligne | décrémente le stock et recalcule le total |
| `trg_commandes_before_update` | avant modification d'une commande | refuse les changements de statut interdits |
| `trg_commandes_after_update` | après annulation | remet en stock et passe le paiement à `rembourse` |
| `trg_produits_after_update` | après modification d'un produit | écrit dans l'historique (stock et prix) |
| `trg_produits_before_delete` | avant suppression d'un produit | refusée si le produit a été commandé |
| `trg_avis_before_insert` | avant un avis | refusé si le client n'a pas reçu le produit |

- **Travaille avec :** les procédures, qui positionnent `@motif_stock`, une **variable de session** (propre à la connexion) lue par le trigger d'historique. Sans motif : « Ajustement manuel ».
- **À savoir expliquer :**
  - Cycle autorisé : `en_attente → payee → expediee → livree` ; annulation seulement depuis `en_attente` ou `payee`.
  - `FOR UPDATE` **verrouille** la ligne du produit jusqu'à la fin de la transaction : deux clients ne peuvent pas acheter en même temps le dernier article.
  - Une règle placée dans un trigger s'applique aussi à un `UPDATE` tapé à la main.

### [05_cursors.sql](../database/05_cursors.sql)

- **Rôle :** les procédures à **curseur**. Un curseur parcourt le résultat d'une requête ligne par ligne, dans une boucle.
- **Éléments :**
  - `afficherProduitsCategorie` : produits actifs d'une catégorie, avec rang, prix formaté et disponibilité (« Rupture », « Stock faible » sous 10, « En stock »).
  - `alerteStockFaible(seuil)` : produits sous le seuil, niveau `CRITIQUE` ou `FAIBLE`, quantité à commander = 3 × seuil - stock.
  - `rapportVentesMensuel(année, mois)` : parcourt les catégories et calcule commandes, articles et chiffre d'affaires (commandes non annulées).
- **Travaille avec :** `Categorie`, `Produit`, `Commande` côté PHP ; `prixALaDate`.
- **À savoir expliquer :** le schéma commun est `DECLARE` le curseur, `OPEN`, `FETCH` en boucle, `CLOSE`. Le gestionnaire `NOT FOUND` met une variable à vrai quand il n'y a plus de ligne. Les résultats sont accumulés dans une **table temporaire**, visible seulement par la connexion en cours. Une simple requête `SELECT` pourrait souvent faire le même travail : le curseur répond à la demande du sujet et permet un traitement ligne par ligne.

### [06_views.sql](../database/06_views.sql)

- **Rôle :** les **vues**, des requêtes enregistrées qui se lisent comme des tables.

| Vue | Contenu |
|---|---|
| `v_catalogue` | produits actifs, catégorie, note moyenne, nombre d'avis |
| `v_categories` | catégories avec le nombre de produits actifs |
| `v_utilisateurs` | comptes **sans** le hash du mot de passe |
| `v_paiements_securises` | paiements sans jeton ni titulaire, carte masquée |
| `v_commandes` | commande, client, livraison, adresse |
| `v_details_commandes` | lignes avec prix unitaire et sous-total calculés |

- **Travaille avec :** les modèles PHP, certaines procédures, le fichier des droits.
- **À savoir expliquer :** les vues cachent les colonnes sensibles. On donne le droit de lire la vue, pas la table.

### [07_roles_grants.sql](../database/07_roles_grants.sql)

- **Rôle :** les **rôles** MySQL (paquets de droits), les comptes et les privilèges (`GRANT` donne un droit, `REVOKE` le retire).

| Rôle | Compte | Droits |
|---|---|---|
| `role_client` | `app_client` | lit `v_catalogue` et `v_categories`, exécute une liste précise de procédures et fonctions ; aucun accès aux tables |
| `role_admin` | `app_admin` | gère catalogue, commandes et livraisons, modère les avis, exécute toutes les routines ; ne lit ni les hash ni la table des paiements |
| `role_backup` | `ecommerce_backup` | lecture seule pour la sauvegarde |

- **Travaille avec :** `Database.php` (deux connexions) et `backup.sh`.
- **À savoir expliquer :**
  - **Moindre privilège** : chaque compte n'a que ce qu'il lui faut. Si la partie publique du site était compromise, `app_client` ne pourrait pas lire les tables.
  - Les procédures sont en `SQL SECURITY DEFINER` (le défaut) : elles s'exécutent avec les droits de leur créateur. On peut donc autoriser la procédure sans ouvrir la table.
  - Sur `utilisateurs`, l'admin a des droits **par colonne** : lire l'identifiant, modifier `role` et `actif`.
  - `REVOKE DELETE` sur les commandes : une commande s'annule, elle ne se supprime pas.
  - Les mots de passe du fichier sont des valeurs de développement, à changer en production.

### [08_seed.sql](../database/08_seed.sql)

- **Rôle :** le **jeu de données** de départ.
- **Éléments :** 10 catégories, 100 produits, 4 comptes (1 admin, 3 clients), 3 adresses (l'une partagée par Alice et Sofia), 4 commandes (une payée, une expédiée, une annulée, une livrée) et 2 avis.
- **Travaille avec :** les procédures et les triggers.
- **À savoir expliquer :** les commandes sont créées par `CALL` et non par des `INSERT` directs : stock, totaux et historique sont donc cohérents, et les règles sont testées dès l'installation. Les mots de passe sont stockés sous forme de **hash bcrypt**.

### [09_events.sql](../database/09_events.sql)

- **Rôle :** un **événement planifié**, c'est-à-dire une tâche que MySQL lance tout seul à heure fixe.
- **Éléments :** `evt_annuler_commandes_impayees`, toutes les heures (première fois 5 minutes après sa création), appelle `annulerCommandesImpayees(48)`.
- **Travaille avec :** la procédure du même nom et le trigger d'annulation.
- **À savoir expliquer :** une commande jamais payée bloquerait du stock. L'événement fonctionne même si personne ne visite le site.

---

## database/tests/ : les tests SQL

Ils se lancent à la main avec l'option `--force`, pour continuer après les erreurs **attendues**. Il n'y a pas de vérification automatique : on lit la sortie et on la compare aux libellés `[KO attendu]` et aux noms de colonnes (`total_attendu_20`).

### [test_scenarios.sql](../database/tests/test_scenarios.sql)

- **Rôle :** dérouler les fonctionnalités avec le compte `root`, sur une base de développement.
- **Éléments :** 19 sections : ajout de produit, recherche, commande et stock, prix historisé, transitions de statut, annulation, expédition, adresses partagées, curseurs, export CSV, paiements masqués, profil, adresse par défaut, réapprovisionnement, avis, annulation automatique, tableau de bord, blocage de connexion.
- **Travaille avec :** toute la base et les données de `08_seed.sql`.
- **À savoir expliquer :** le test modifie la base (il crée des commandes et des adresses, et désactive à la fin son produit de test). Pour repartir à zéro : `docker compose down -v` puis `up`.

### [test_privileges.sql](../database/tests/test_privileges.sql)

- **Rôle :** prouver que les droits fonctionnent, avec le compte `app_client`.
- **Éléments :** des accès qui doivent réussir (vue, procédures autorisées) et des accès qui doivent être refusés (tables, procédures d'administration, identifiant `NULL`, commande d'un autre client), plus une tentative d'injection SQL qui renvoie zéro ligne.
- **Travaille avec :** `07_roles_grants.sql`.
- **À savoir expliquer :** c'est la démonstration la plus parlante de la sécurité devant le jury.

---

## public/ : la porte d'entrée

Seul ce dossier est accessible par le web. Le code PHP de `src/` et le fichier de configuration sont en dehors.

### [index.php](../public/index.php)

- **Rôle :** le **contrôleur frontal** : le point d'entrée unique des pages.
- **Éléments :** charge `bootstrap.php`, déclare les **routes** (méthode + chemin → méthode d'un contrôleur) regroupées en catalogue, compte, commande, espace client et administration, puis appelle `dispatch`.
- **Travaille avec :** `Router` et tous les contrôleurs.
- **À savoir expliquer :** toute la carte du site est lisible dans un seul fichier. Les actions qui modifient quelque chose sont en `POST`.

### [.htaccess](../public/.htaccess)

- **Rôle :** configuration Apache du dossier.
- **Éléments :** la **réécriture d'URL** envoie vers `index.php` tout ce qui n'est pas un fichier ou un dossier existant ; trois en-têtes de sécurité : `nosniff` (le navigateur ne devine pas le type d'un fichier), `X-Frame-Options: DENY` (le site ne peut pas être affiché dans une page tierce), `Referrer-Policy` (limite l'adresse transmise aux autres sites).
- **Travaille avec :** le [Dockerfile](../docker/php/Dockerfile), qui active `rewrite` et `headers`.

---

## src/ : démarrage et fonctions communes

### [bootstrap.php](../src/bootstrap.php)

- **Rôle :** préparer l'application avant de traiter la requête.
- **Éléments :**
  - l'**autoloader** : charge automatiquement le fichier d'une classe à partir de son nom (`App\Core\Router` → `src/Core/Router.php`) ;
  - le chargement de `helpers.php` et de la configuration ;
  - l'affichage des erreurs seulement si `APP_ENV=dev` ;
  - le démarrage de la session ;
  - un gestionnaire des erreurs non rattrapées : il les écrit dans le journal et affiche une page propre (code 400 pour une erreur métier, 500 sinon).
- **Travaille avec :** `Config`, `Session`, `View`, `ErreurMetier`.
- **À savoir expliquer :** hors développement, le visiteur ne voit pas le détail technique d'une erreur.

### [helpers.php](../src/helpers.php)

- **Rôle :** petites fonctions utilisées dans les vues.
- **Éléments :** `e` (échappement HTML), `euros`, `date_fr`, `champ_csrf`, `ancien` (réaffiche une saisie après une erreur), `etoiles`, `page_active` (signale le lien de la page courante).
- **Travaille avec :** `views/` et `Csrf`.
- **À savoir expliquer :** `e` protège contre le **XSS** (du code malveillant glissé dans un texte puis exécuté par le navigateur d'un autre) en transformant `<`, `>` et les guillemets en texte inoffensif.

---

## src/Core/ : le noyau

### [Router.php](../src/Core/Router.php)

- **Rôle :** trouver le contrôleur qui correspond à la requête.
- **Éléments :** `get`, `post`, `dispatch`. Un segment `{id}` ne capture que des chiffres (10 au plus), transmis en entier à la méthode.
- **Travaille avec :** `index.php`, les contrôleurs, `View`.
- **À savoir expliquer :** chemin inconnu → **404** ; chemin connu avec la mauvaise méthode → **405**. Un identifiant comme `/produit/abc` n'atteint jamais le contrôleur.

### [Controller.php](../src/Core/Controller.php)

- **Rôle :** classe mère de tous les contrôleurs. Elle est **abstraite** : on ne l'utilise qu'en héritant d'elle.
- **Éléments :**
  - `afficher`, `rediriger`, `introuvable` ;
  - `exigerConnexion`, `exigerAdmin` (sinon page 403) ;
  - `verifierCsrf` ;
  - `texte`, `entier`, `decimal`, `parametre` : lecture contrôlée des champs ;
  - `tenter` : exécute une action ; succès → message et redirection ; `ErreurMetier` → saisie mémorisée, message et retour au formulaire ;
  - `pagePrecedente`.
- **Travaille avec :** `Auth`, `Csrf`, `Session`, `View`.
- **À savoir expliquer :**
  - `tenter` évite de répéter le même `try/catch` dans chaque action.
  - La redirection en code **303** après un `POST` évite de renvoyer le formulaire quand on recharge la page.
  - `rediriger` n'accepte que des chemins internes : pas de **redirection ouverte** vers un site pirate.

### [Database.php](../src/Core/Database.php)

- **Rôle :** le seul endroit qui ouvre les connexions à MySQL, avec **PDO** (l'outil standard de PHP pour parler à une base).
- **Éléments :** `connexion` (compte `client` ou `admin`, créée une seule fois par requête), `appeler` (procédure), `appelerAvecSortie` (procédure avec paramètre `OUT`), `lignes`, `ligne`, `modifier`, `dernierId` ; en interne `executer`, `traduire`, `verifierNom`.
- **Travaille avec :** tous les modèles, `Config`, `ErreurMetier`.
- **À savoir expliquer :**
  - **Requête préparée** : le texte SQL contient des `?` et les valeurs sont envoyées à part. Une saisie ne peut donc pas devenir du code SQL. `ATTR_EMULATE_PREPARES => false` demande de vraies requêtes préparées côté MySQL.
  - Un nom de procédure ne peut pas être un paramètre `?` : `verifierNom` n'accepte que des lettres et `_`.
  - `traduire` transforme une erreur `45000` (ou un doublon) en `ErreurMetier`, dont le message peut être montré.
  - `closeCursor` libère les résultats restants d'un `CALL` avant la requête suivante.

### [Auth.php](../src/Core/Auth.php)

- **Rôle :** savoir qui est connecté.
- **Éléments :** `connecter`, `deconnecter`, `estConnecte`, `estAdmin`, `id`, `utilisateur`, `rafraichir`.
- **Travaille avec :** `Session`, `Utilisateur`, `Role`.
- **À savoir expliquer :** la session garde seulement l'identifiant, le nom, l'e-mail et le rôle, jamais le hash. L'identifiant de session est régénéré à la connexion.

### [Session.php](../src/Core/Session.php)

- **Rôle :** gérer la **session**, la mémoire côté serveur d'un visiteur entre deux pages, repérée par un cookie.
- **Éléments :** `demarrer`, `regenerer`, `detruire`, `get`, `set`, `retirer`, `flash` et `lireFlash` (messages affichés une seule fois), `memoriserSaisie` et `lireSaisie`.
- **Travaille avec :** `Auth`, `Csrf`, `Controller`, `View`.
- **À savoir expliquer :**
  - Cookie `HttpOnly` (illisible par JavaScript), `SameSite=Lax` (limite l'envoi depuis un autre site), `Secure` en HTTPS.
  - `regenerer` empêche la **fixation de session** (un attaquant qui impose son identifiant à la victime).
  - `memoriserSaisie` retire les mots de passe avant de stocker.

### [Csrf.php](../src/Core/Csrf.php)

- **Rôle :** bloquer les attaques **CSRF** : un autre site qui fait envoyer un formulaire à votre insu, avec votre session.
- **Éléments :** `jeton` (aléatoire, lié à la session), `champ` (champ caché), `valide`.
- **Travaille avec :** `champ_csrf` dans les vues, `verifierCsrf` dans les contrôleurs.
- **À savoir expliquer :** le site tiers ne connaît pas le jeton, donc sa requête est refusée. `hash_equals` compare en temps constant, pour ne rien révéler par la durée.

### [View.php](../src/Core/View.php)

- **Rôle :** fabriquer la page.
- **Éléments :** `afficher(vue, données, gabarit)` ajoute l'utilisateur connecté, les messages et la saisie, exécute la vue en **mémoire tampon** (le HTML est capturé au lieu d'être envoyé), puis l'insère dans `views/layout.php`.
- **Travaille avec :** `Auth`, `Session`, `views/`.
- **À savoir expliquer :** l'en-tête et le pied de page sont écrits une seule fois.

### [Config.php](../src/Core/Config.php)

- **Rôle :** lire la configuration.
- **Éléments :** `charger` (lit un fichier `.env`) et `get`.
- **Travaille avec :** `bootstrap.php`, `Database`.
- **À savoir expliquer :** une **variable d'environnement** (fournie par Docker) a priorité sur le fichier. Les secrets restent hors du code et hors de Git.

### [ErreurMetier.php](../src/Core/ErreurMetier.php)

- **Rôle :** un type d'**exception** (erreur qui interrompt le traitement) réservé aux règles de gestion refusées.
- **Travaille avec :** `Database`, les modèles, les contrôleurs.
- **À savoir expliquer :** son message est destiné à l'utilisateur ; les autres erreurs restent techniques et cachées.

---

## src/Controllers/ : les contrôleurs

Tous héritent de `Controller`. Les actions en `POST` vérifient le jeton CSRF.

### [AuthController.php](../src/Controllers/AuthController.php)

- **Rôle :** inscription, connexion, déconnexion.
- **Éléments :** `connexion`, `seConnecter`, `inscription`, `sInscrire`, `deconnexion`, `apresConnexion`.
- **Travaille avec :** `Utilisateur`, `Auth`, `Session`.
- **À savoir expliquer :** un mot de passe faux et un e-mail inconnu donnent le même message. Après connexion, on revient à la page demandée au départ (une commande en cours, par exemple).

### [CatalogueController.php](../src/Controllers/CatalogueController.php)

- **Rôle :** les pages publiques.
- **Éléments :** `accueil`, `categorie`, `produit` (avec les avis), `recherche` (terme coupé à 100 caractères), `creditsPhotos` (lit `public/img/produits/credits.json` s'il existe).
- **Travaille avec :** `Categorie`, `Produit`.
- **À savoir expliquer :** aucune connexion n'est nécessaire. La page catégorie utilise la procédure à curseur.

### [CommandeController.php](../src/Controllers/CommandeController.php)

- **Rôle :** le tunnel panier → adresse → commande → paiement.
- **Éléments :** `recevoirPanier`, `validation`, `passer`, `paiement`, `payer`.
- **Travaille avec :** `Panier`, `Commande`, `Utilisateur`, `MethodePaiement`, `StatutCommande`.
- **À savoir expliquer :** `paiement` et `payer` recherchent la commande parmi celles du client connecté : changer le numéro dans l'URL donne « Commande introuvable ». Après la commande, un indicateur en session demande à la page de paiement de vider le panier du navigateur.

### [CompteController.php](../src/Controllers/CompteController.php)

- **Rôle :** l'espace client.
- **Éléments :** `client` (privée : exige la connexion et un compte actif), `tableau`, `modifierProfil`, `changerMotDePasse`, `versTableau`, `adresses`, `ajouterAdresse`, `retirerAdresse`, `adresseParDefaut`, `commandes`, `commande`, `annulerCommande`, `donnerAvis`.
- **Travaille avec :** `Utilisateur`, `Commande`, `Auth`.
- **À savoir expliquer :** l'identifiant du client vient **toujours de la session**, jamais de l'URL ni du formulaire. `ajouterAdresse` n'accepte que deux pages de retour.

### [Admin/TableauDeBordController.php](../src/Controllers/Admin/TableauDeBordController.php)

- **Rôle :** la page d'accueil de l'administration.
- **Éléments :** `index` : indicateurs, commandes à expédier (statut `payee`), alertes de stock (seuil 5).
- **Travaille avec :** `Commande`, `Produit`.

### [Admin/ProduitController.php](../src/Controllers/Admin/ProduitController.php)

- **Rôle :** gérer le catalogue.
- **Éléments :** `index` (recherche et filtre), `nouveau`, `creer`, `fiche` (avec historique), `modifier`, `prix`, `stock`, `activation`.
- **Travaille avec :** `Produit`, `Categorie`.
- **À savoir expliquer :** prix et stock ont leurs propres formulaires parce qu'ils passent par des procédures qui contrôlent et historisent. Il n'y a pas de suppression, seulement le retrait de la vente.

### [Admin/CategorieController.php](../src/Controllers/Admin/CategorieController.php)

- **Rôle :** gérer les catégories.
- **Éléments :** `index`, `creer`, `modifier`.
- **Travaille avec :** `Categorie`.

### [Admin/CommandeController.php](../src/Controllers/Admin/CommandeController.php)

- **Rôle :** suivre les commandes, les paiements et exporter.
- **Éléments :** `index` (filtre par statut), `fiche`, `expedier`, `livrer`, `annuler`, `paiements`, `export`.
- **Travaille avec :** `Commande`, `Paiement`, `StatutCommande`.
- **À savoir expliquer :** un **CSV** est un fichier texte en colonnes, ouvrable dans un tableur. L'export ajoute un **BOM** (marque en début de fichier) pour les accents dans Excel et préfixe d'une apostrophe les cellules commençant par `= + - @`, qui seraient sinon lues comme des formules.

### [Admin/UtilisateurController.php](../src/Controllers/Admin/UtilisateurController.php)

- **Rôle :** gérer les comptes.
- **Éléments :** `index`, `activation`, `role`, `autreUtilisateur`.
- **Travaille avec :** `Utilisateur`, `Role`.
- **À savoir expliquer :** un admin ne peut ni se désactiver ni se retirer ses droits ici, pour ne pas s'enfermer dehors.

### [Admin/AvisController.php](../src/Controllers/Admin/AvisController.php)

- **Rôle :** la modération.
- **Éléments :** `index`, `supprimer` (l'avis est identifié par le couple client + produit).
- **Travaille avec :** `Avis`.

### [Admin/RapportController.php](../src/Controllers/Admin/RapportController.php)

- **Rôle :** afficher les rapports issus des curseurs.
- **Éléments :** `index` : alertes de stock (seuil 10 par défaut) et ventes du mois choisi.
- **Travaille avec :** `Commande`, `Produit`.

---

## src/Models/ : les modèles

Un modèle est un objet construit à partir d'une ligne renvoyée par MySQL. Ses **getters** (méthodes qui lisent une valeur : `nom()`, `prix()`) donnent le bon type. Les noms des méthodes d'action reprennent souvent ceux des procédures.

### [Entite.php](../src/Models/Entite.php)

- **Rôle :** classe mère des objets métier.
- **Éléments :** le constructeur, `depuisLignes`, `depuisLigne`, `date`, et l'interface `ArrayAccess` (lire `$objet['nom']` comme un tableau).
- **Travaille avec :** toutes les classes modèles.
- **À savoir expliquer :** l'objet est en **lecture seule** : modifier une donnée passe par une méthode métier, donc par la base.

### [Utilisateur.php](../src/Models/Utilisateur.php)

- **Rôle :** comptes, connexion, profil et actions du client.
- **Éléments :** `inscrireUtilisateur`, `authentifier`, `monProfil`, `modifierProfil`, `changerMotDePasse`, `mesAdresses`, `ajouterAdresse`, `retirerAdresse`, `definirAdresseParDefaut`, `mesCommandes`, `donnerAvis` ; côté admin `tous`, `trouverAdmin`, `definirActif`, `definirRole` ; `validerMotDePasse`.
- **Travaille avec :** `Database`, `Role`, `CarnetAdresse`, `Commande`.
- **À savoir expliquer :**
  - **Hacher** un mot de passe : le transformer en une empreinte qu'on ne peut pas inverser. `password_hash` hache, `password_verify` compare ; la base ne voit jamais le mot de passe.
  - Si l'e-mail n'existe pas, on vérifie quand même un faux hash : la réponse prend le même temps.
  - Mot de passe : 8 caractères au moins avec une lettre et un chiffre, 72 octets au plus (limite de bcrypt).
  - Changer de mot de passe exige l'ancien.
  - `password_needs_rehash` met à jour un ancien hash à la connexion.

### [Role.php](../src/Models/Role.php)

- **Rôle :** une **énumération** (`enum`), c'est-à-dire une liste fermée de valeurs : `Admin`, `Client`.
- **Éléments :** `libelle`.
- **Travaille avec :** `Utilisateur`, `Auth`, la page des comptes.
- **À savoir expliquer (vaut pour toutes les énumérations) :** elles reprennent les valeurs `ENUM` de MySQL et évitent les fautes de frappe dans le code.

### [Produit.php](../src/Models/Produit.php)

- **Rôle :** un produit.
- **Éléments :** getters ; `trouver`, `trouverPlusieurs`, `rechercherProduits`, `avisProduit` ; côté admin `trouverAdmin`, `tousAdmin`, `ajouterProduit`, `modifierPrix`, `reapprovisionnerProduit`, `definirActif`, `modifierFiche`, `historique`, `alerteStockFaible`.
- **Travaille avec :** `Database`, `Avis`, `HistoriqueProduit`.
- **À savoir expliquer :** côté public on lit la vue `v_catalogue` (produits actifs seulement) ; côté admin on lit la table avec le compte `app_admin`.

### [Categorie.php](../src/Models/Categorie.php)

- **Rôle :** une catégorie.
- **Éléments :** `toutes`, `trouver`, `afficherProduitsCategorie`, `creer`, `modifier`, `valider` (nom obligatoire, 100 caractères au plus).
- **Travaille avec :** la vue `v_categories`, la procédure à curseur.

### [Panier.php](../src/Models/Panier.php)

- **Rôle :** le panier reçu du navigateur. Il n'existe pas de table panier.
- **Éléments :** `depuisJson`, `disponible`, `estVide`, `versJson`, `lignes`, `total`, `nombreLignes`. Limites : 50 lignes, quantité de 1 à 99.
- **Travaille avec :** `Produit`, `Commande`, `CommandeController`.
- **À savoir expliquer :** les données du navigateur ne sont pas fiables : on ne garde que des entiers valides, et les prix viennent du catalogue.

### [Commande.php](../src/Models/Commande.php)

- **Rôle :** une commande et ses actions.
- **Éléments :** getters, `livraison` ; `passerCommande`, `pourClient`, `trouverPourClient`, `lignes`, `annulerCommande`, `payer` ; côté admin `toutes`, `trouver`, `expedierCommande`, `confirmerLivraison`, `paiement`, `rapportDetailsCommandes`, `tableauDeBord`, `rapportVentesMensuel`.
- **Travaille avec :** `Database`, `Panier`, `LigneCommande`, `Livraison`, `Paiement`, `PrestatairePaiementSimule`.
- **À savoir expliquer :** pour `lignes` et `annulerCommande`, un identifiant client `null` signifie « administrateur » et fait utiliser la connexion admin.

### [LigneCommande.php](../src/Models/LigneCommande.php)

- **Rôle :** une ligne de commande.
- **Éléments :** `idProduit`, `produit`, `quantite`, `prixUnitaire`, `sousTotal`.
- **Travaille avec :** la procédure `detailCommande`.
- **À savoir expliquer :** le prix unitaire est calculé, pas stocké.

### [Paiement.php](../src/Models/Paiement.php)

- **Rôle :** un paiement.
- **Éléments :** getters, `enregistrerPaiement`, `tous`, `pourCommande`.
- **Travaille avec :** la procédure `enregistrerPaiement` et la vue `v_paiements_securises`.
- **À savoir expliquer :** la lecture passe uniquement par la vue masquée.

### [PrestatairePaiementSimule.php](../src/Models/PrestatairePaiementSimule.php)

- **Rôle :** imiter un prestataire de paiement (Stripe, PayPal).
- **Éléments :** `autoriser` renvoie un jeton aléatoire et, pour une carte, les chiffres de test `4242`. Le paiement est toujours accepté.
- **Travaille avec :** `Commande::payer`, `MethodePaiement`.
- **À savoir expliquer :** un **jeton** est une référence fournie par le prestataire à la place de la carte. Dans un vrai site, le numéro de carte n'arrive jamais sur notre serveur. Il faut dire clairement au jury que c'est une simulation.

### [Adresse.php](../src/Models/Adresse.php)

- **Rôle :** une adresse.
- **Éléments :** getters et `enLigne` (adresse sur une ligne).
- **Travaille avec :** `CarnetAdresse`, qui en hérite.

### [CarnetAdresse.php](../src/Models/CarnetAdresse.php)

- **Rôle :** une adresse **vue par un client**.
- **Éléments :** `libelle`, `parDefaut`, en plus de ceux d'`Adresse`.
- **Travaille avec :** `Utilisateur::mesAdresses`.
- **À savoir expliquer :** la même adresse peut être « Domicile » pour l'un et « Parents » pour l'autre : ces données appartiennent au lien, pas à l'adresse.

### [Avis.php](../src/Models/Avis.php)

- **Rôle :** un avis.
- **Éléments :** getters, `pourProduit`, `tous` (modération), `supprimer`.
- **Travaille avec :** `avisProduit`, `v_utilisateurs`, `AvisController`.
- **À savoir expliquer :** le public voit « Alice M. » ; l'admin voit le nom complet.

### [HistoriqueProduit.php](../src/Models/HistoriqueProduit.php)

- **Rôle :** une ligne de l'historique d'un produit.
- **Éléments :** getters et `pourProduit` (200 dernières lignes, la plus récente en premier).
- **Travaille avec :** `Produit::historique`, `TypeModification`.

### [Livraison.php](../src/Models/Livraison.php)

- **Rôle :** le suivi d'une commande.
- **Éléments :** `statut`, `transporteur`, `numeroSuivi`.
- **Travaille avec :** `Commande::livraison`, colonnes de `v_commandes`.

### Les autres énumérations

| Fichier | Valeurs | À savoir |
|---|---|---|
| [StatutCommande.php](../src/Models/StatutCommande.php) | en attente, payée, expédiée, livrée, annulée | `peutEtreAnnulee` reprend la règle du trigger |
| [StatutLivraison.php](../src/Models/StatutLivraison.php) | en préparation, expédiée, en transit, livrée | les procédures n'écrivent jamais « en transit » |
| [StatutPaiement.php](../src/Models/StatutPaiement.php) | en attente, accepté, refusé, remboursé | les procédures et triggers n'écrivent que « accepté » et « remboursé » |
| [MethodePaiement.php](../src/Models/MethodePaiement.php) | carte, PayPal, virement | fournit la liste affichée au paiement |
| [TypeModification.php](../src/Models/TypeModification.php) | stock, prix | utilisé par l'historique |

Chacune fournit une méthode `libelle` pour l'affichage en français, sauf `TypeModification`.

---

## Docker, configuration et sauvegarde

**Docker** fait tourner des programmes dans des **conteneurs**, des environnements isolés et identiques sur tous les postes.

### [docker-compose.yml](../docker-compose.yml)

- **Rôle :** décrire les trois services et les lancer ensemble.

| Service | Image | Port sur le PC |
|---|---|---|
| `db` | MySQL 8.4 | 3307 |
| `web` | PHP 8.4 avec Apache | 8080 |
| `phpmyadmin` | phpMyAdmin (gestion de la base dans le navigateur) | 8081 |

- **Éléments :** le volume `db_data` conserve les données ; `./database` est lu au premier démarrage ; `./exports` reçoit les fichiers de `INTO OUTFILE` ; le **healthcheck** (test de bonne santé) fait attendre `web` jusqu'à ce que la base réponde.
- **Travaille avec :** `.env`, le Dockerfile, les scripts SQL.
- **À savoir expliquer :** modifier un script SQL n'a d'effet qu'après `docker compose down -v` (qui **efface les données**).

### [Dockerfile](../docker/php/Dockerfile)

- **Rôle :** construire l'image du serveur web.
- **Éléments :** ajoute l'extension `pdo_mysql`, active `rewrite` et `headers`, fait de `/public` la racine du site et autorise les fichiers `.htaccess`.
- **À savoir expliquer :** seul `public/` est servi : `src/` et `.env` ne sont pas accessibles par une URL.

### [.env.example](../.env.example)

- **Rôle :** modèle du fichier `.env`, à copier puis adapter.
- **Éléments :** mot de passe `root` de MySQL, `APP_ENV`, adresse de la base, identifiants des comptes `app_client` et `app_admin`.
- **Travaille avec :** `docker-compose.yml`, `Config`.
- **À savoir expliquer :** `.env` contient les secrets et il est ignoré par Git ; seul le modèle est versionné.

### [backup.sh](../scripts/backup.sh)

- **Rôle :** sauvegarder la base.
- **Éléments :** `mysqldump` (export de la base en SQL) avec procédures, triggers et événements ; `--single-transaction` pour une copie cohérente sans bloquer le site ; compression `gzip` ; vérification de l'archive et de la ligne « Dump completed » ; **rotation** (suppression des sauvegardes anciennes, réglée sur 7 jours). Deux modes : dans le conteneur Docker, ou sur un serveur avec un fichier d'identifiants protégé.
- **Travaille avec :** le compte `ecommerce_backup`, `cron` (le planificateur de tâches de Linux, réglé à 2 h du matin d'après l'en-tête du script ; la planification est à installer à la main).
- **À savoir expliquer :** une sauvegarde invalide est supprimée et le script échoue. La sauvegarde porte sur la base `ecommerce` : les comptes et rôles MySQL se recréent avec `07_roles_grants.sql`.
