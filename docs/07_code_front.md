# Le code du front, fichier par fichier

Ce document explique le **front**, c'est-à-dire tout ce que le navigateur affiche : les pages (`views/`), les scripts (`public/js/`), les feuilles de style (`public/css/`) et l'icône du site. Le PHP côté serveur (contrôleurs, modèles) et le SQL sont expliqués dans [06_code_back.md](06_code_back.md).

## 1. Vue d'ensemble

### Comment une page est construite

1. Toutes les adresses arrivent dans un seul fichier, [public/index.php](../public/index.php) (le **point d'entrée unique**). Les fichiers qui existent vraiment (CSS, JS, images) sont servis directement, grâce à [public/.htaccess](../public/.htaccess).
2. Le **routeur** ([src/Core/Router.php](../src/Core/Router.php)) associe une **route** (une méthode HTTP et un chemin, par exemple `GET /produit/{id}`) à une fonction. **GET** sert à lire une page, **POST** à envoyer un formulaire qui modifie quelque chose. `{id}` n'accepte que des chiffres.
3. Le **contrôleur** est la classe PHP qui reçoit la demande : il vérifie les droits, demande les données aux modèles, puis choisit une vue.
4. La **vue** est un fichier PHP du dossier `views/`, qui contient surtout du HTML. Elle ne parle jamais à la base de données : elle affiche ce qu'on lui donne.
5. [View::afficher](../src/Core/View.php) exécute la vue, garde le HTML produit dans la variable `$contenu`, puis l'insère dans le **layout** (ou gabarit), [views/layout.php](../views/layout.php), qui contient l'en-tête, le pied de page et le panier.
6. Un **partiel** est un morceau de page réutilisé par plusieurs vues (un menu, un formulaire). On l'inclut avec `require`.

Toutes les vues reçoivent, en plus de leurs données propres (et souvent `$titre`, le titre de l'onglet) :

| Variable | Contenu |
|---|---|
| `$utilisateurConnecte` | identifiant, prénom, nom, e-mail et rôle, ou `null` pour un visiteur |
| `$messagesFlash` | les **messages flash** : messages enregistrés en session et affichés une seule fois (succès, erreur, info) |
| `$saisie` | les champs déjà tapés, pour re-remplir un formulaire après une erreur (les mots de passe ne sont jamais gardés) |

La **session** est une mémoire côté serveur, propre à chaque visiteur, reconnue grâce à un cookie.

### Trois mécanismes à connaître par cœur

**L'échappement, `e()`.** Une attaque **XSS** consiste à faire exécuter du code JavaScript dans le navigateur d'un autre visiteur, par exemple en écrivant `<script>` dans un avis. La fonction `e()` de [src/helpers.php](../src/helpers.php) appelle `htmlspecialchars` : les caractères `< > & " '` sont transformés en texte inoffensif. Les vues l'utilisent sur les textes venus de la base ou de l'utilisateur. Les nombres convertis avec `(int)` ou renvoyés par une méthode typée `int` (comme `id()`) n'en ont pas besoin. Quelques fonctions fabriquent volontairement du HTML et ne sont donc pas échappées : `champ_csrf()`, `icone()`, et `$contenu` dans le layout.

**Le jeton CSRF, `champ_csrf()`.** Une attaque **CSRF** consiste, depuis un autre site, à faire envoyer un formulaire à notre site par le navigateur d'une personne connectée. Pour l'empêcher, chaque formulaire POST contient un champ caché avec un **jeton** : une longue valeur aléatoire gardée en session ([src/Core/Csrf.php](../src/Core/Csrf.php)). Le serveur compare les deux ; l'autre site ne peut pas connaître le jeton. Les formulaires GET (recherche, filtres) ne modifient rien et n'en ont pas.

**Redirection après un POST.** Après un formulaire, le contrôleur n'affiche pas directement une page : il redirige (code 303), le plus souvent après avoir enregistré un message flash. Ainsi, rafraîchir la page ne renvoie pas le formulaire.

Les autres fonctions d'affichage de `helpers.php` : `euros()` (1 299,90 €), `date_fr()` (jj/mm/aaaa), `ancien()` (re-remplit un champ, déjà échappé), `etoiles()` (note sur 5) et `page_active()` (marque le lien de la page en cours).

### Où vit le panier

- Le panier est stocké **dans le navigateur**, avec le **localStorage** (un petit espace de stockage propre au site, qui reste après la fermeture de l'onglet), sous la clé `comptoir.panier`. Il est géré par [public/js/app.js](../public/js/app.js). Rien n'est écrit en base tant qu'on n'a pas commandé, et on peut le remplir sans compte.
- Au clic sur « Passer la commande », le navigateur envoie seulement les identifiants et les quantités à `POST /commande`. Le serveur les met en session, et **relit les noms et les prix dans la base**. Modifier le localStorage ne permet donc pas de changer un prix.
- Une fois la commande créée, le panier est effacé de la session, puis du navigateur par [vider-panier.js](../public/js/vider-panier.js).

## 2. Le gabarit et les partiels

### [views/layout.php](../views/layout.php)

- **Rôle** : le cadre commun à toutes les pages HTML : `<head>`, en-tête (logo, recherche, liens), zone de messages, contenu, pied de page, panneau du panier et zone de notification.
- **URL** : toutes.
- **Données** : `$titre`, `$contenu`, `$utilisateurConnecte`, `$_GET['q']` (pour garder le mot cherché dans la barre).
- **Formulaires** : recherche (`GET /recherche`), déconnexion (`POST /deconnexion`), envoi du panier (`POST /commande`, avec un champ caché `panier` rempli par le JavaScript).
- **À expliquer** :
  - Le lien « Administration » n'apparaît que pour le rôle `admin`. Ce n'est que de l'affichage : la vraie protection est dans les contrôleurs, avec `exigerAdmin()`.
  - La déconnexion est un formulaire POST avec jeton, pas un simple lien, pour qu'un autre site ne puisse pas vous déconnecter.
  - L'**accessibilité** (usage au clavier ou avec un lecteur d'écran) : lien « Aller au contenu » et attributs `aria-*` qui décrivent les éléments.
  - Les attributs `data-...` sont des repères que le JavaScript utilise pour trouver les éléments.

### [views/partials/flash.php](../views/partials/flash.php)

- **Rôle** : affiche les messages flash en haut du contenu. **URL** : toutes (inclus par le layout).
- **Données** : `$messagesFlash`. **Formulaires** : aucun.
- **À expliquer** : le message est échappé avec `e()`. Une erreur reçoit `role="alert"` (annoncée tout de suite par un lecteur d'écran), les autres `role="status"`.

### [views/partials/icones.php](../views/partials/icones.php)

- **Rôle** : fonctions d'images. `icone()` renvoie un dessin **SVG** (image décrite par des formes, nette à toute taille) ; `image_produit()` trouve la photo d'un produit ; `style_categorie()` choisit l'icône d'une catégorie.
- **URL** : partout (l'icône du panier), et les pages catégorie et produit.
- **Données** : un nom d'icône, un produit ou un numéro de catégorie. **Formulaires** : aucun.
- **À expliquer** :
  - Priorité pour la photo : la colonne `image_url` si elle commence par `/` ou `https://`, sinon le fichier `public/img/produits/{id}.jpg` (ou `jpeg`, `webp`, `png`), sinon une icône à la place.
  - `?v=` suivi de la date du fichier force le navigateur à recharger une photo modifiée.
  - La vérification du début de l'URL bloque les adresses dangereuses comme `javascript:`.

## 3. Catalogue (`views/catalogue/`)

Pages ouvertes à tous, servies par `CatalogueController`.

### [accueil.php](../views/catalogue/accueil.php)

- **Rôle** : liste des catégories avec description et nombre de produits. **URL** : `/`.
- **Données** : `$categories`. **Formulaires** : aucun.
- **À expliquer** : une boucle `foreach` crée une carte par catégorie ; `e()` sur le nom et la description.

### [categorie.php](../views/catalogue/categorie.php)

- **Rôle** : grille des produits d'une catégorie, avec recherche, filtre « en stock » et tri. **URL** : `/categorie/{id}`.
- **Données** : `$categorie`, `$produits` (préparés par la procédure à curseur `afficherProduitsCategorie` : rang, prix formaté, disponibilité).
- **Formulaires** : aucun. Les champs de filtre agissent uniquement dans la page, en JavaScript, sans recharger.
- **À expliquer** :
  - Chaque carte porte ses informations dans des attributs `data-` (`data-id`, `data-nom`, `data-prix`, `data-stock`, `data-image`, `data-rang`), lus par `app.js`.
  - Un produit en rupture a un bouton désactivé (`disabled`).
  - La disponibilité est écrite en toutes lettres, en plus de la couleur.

### [produit.php](../views/catalogue/produit.php)

- **Rôle** : fiche détaillée d'un produit (photo, prix, stock, description, avis). **URL** : `/produit/{id}`.
- **Données** : `$produit`, `$avis`, `$peutNoter` (vrai si le visiteur est connecté).
- **Formulaire** : « Donner mon avis », `POST /produit/{id}/avis` (note de 1 à 5, commentaire de 1000 caractères au plus), avec jeton CSRF.
- **À expliquer** :
  - `nl2br(e(...))` : d'abord échapper, **ensuite** transformer les retours à la ligne en `<br>`. Dans l'ordre inverse, les `<br>` seraient affichés comme du texte.
  - Le formulaire est proposé à tout utilisateur connecté, mais c'est la base (un **trigger**, code déclenché automatiquement lors d'une écriture) qui refuse l'avis si le client n'a pas reçu le produit.
  - Les avis affichent le prénom et l'initiale du nom seulement.

### [recherche.php](../views/catalogue/recherche.php)

- **Rôle** : moteur de recherche (nom, description, catégorie) et tableau des résultats. **URL** : `/recherche?q=...`.
- **Données** : `$terme`, `$produits`, `$erreur`.
- **Formulaire** : `GET /recherche`, sans jeton car il ne modifie rien. Le mot cherché reste dans l'URL, qu'on peut partager.
- **À expliquer** : `e($terme)` est indispensable, car ce texte vient directement de l'URL. La recherche demande au moins 2 caractères (vérifié par le navigateur avec `minlength`, et surtout par la base).

### [credits_photos.php](../views/catalogue/credits_photos.php)

- **Rôle** : tableau des auteurs et licences des photos. **URL** : `/credits-photos` (lien en pied de page).
- **Données** : `$credits` (lus dans le fichier `public/img/produits/credits.json`), `$noms` (noms des produits encore en vente).
- **Formulaires** : aucun.
- **À expliquer** : les licences libres imposent de citer l'auteur. Même un fichier **JSON** (format de données en texte) est échappé avec `e()`. `rel="noopener"` empêche la page ouverte dans un nouvel onglet d'agir sur la nôtre.

## 4. Connexion et inscription (`views/auth/`)

Servies par `AuthController`. Une personne déjà connectée est redirigée vers son espace.

### [connexion.php](../views/auth/connexion.php)

- **Rôle** : formulaire de connexion. **URL** : `/connexion`.
- **Données** : `$saisie`. **Formulaire** : `POST /connexion` (e-mail, mot de passe, jeton).
- **À expliquer** :
  - Après une erreur, l'e-mail est re-rempli avec `ancien()`, jamais le mot de passe.
  - Le message d'erreur ne dit pas si c'est l'e-mail ou le mot de passe qui est faux. Après 5 échecs, le compte est bloqué 15 minutes.
  - Après la connexion, on revient à la page qu'on voulait atteindre (par exemple la commande en cours).

### [inscription.php](../views/auth/inscription.php)

- **Rôle** : création d'un compte client. **URL** : `/inscription`.
- **Données** : `$saisie`. **Formulaire** : `POST /inscription` (prénom, nom, e-mail, mot de passe et confirmation).
- **À expliquer** : `required`, `maxlength` et `minlength` aident l'utilisateur, mais peuvent être contournés ; le serveur revérifie. Le mot de passe est **haché** (transformé de façon irréversible) avant d'être enregistré.

## 5. Tunnel de commande (`views/commande/`)

Servies par `CommandeController`, réservées aux personnes connectées.

### [validation.php](../views/commande/validation.php)

- **Rôle** : récapitulatif du panier et choix de l'adresse de livraison. **URL** : `/commande/validation`.
- **Données** : `$lignes` (produit, quantité, sous-total), `$total`, `$adresses`.
- **Formulaires** : `POST /commande/validation` (champ `id_adresse`) et le partiel d'ajout d'adresse (`POST /mon-compte/adresses`, avec `retour` pour revenir ici).
- **À expliquer** :
  - Les prix viennent du catalogue relu par le serveur, pas du navigateur.
  - Une alerte s'affiche si la quantité dépasse le stock ; le refus définitif vient de la base, qui annule alors toute la commande.
  - L'adresse par défaut est cochée d'avance. Sans adresse, le formulaire d'ajout est ouvert directement (balise `<details>`, un bloc repliable).

### [paiement.php](../views/commande/paiement.php)

- **Rôle** : paiement d'une commande en attente. **URL** : `/commande/{id}/paiement`.
- **Données** : `$commande`, `$lignes`, `$methodes` (carte, PayPal, virement), `$viderPanier`.
- **Formulaire** : `POST /commande/{id}/paiement` (méthode, titulaire, jeton CSRF).
- **À expliquer** :
  - Le paiement est **simulé** : aucun numéro de carte n'est demandé. Sur un vrai site, il serait saisi chez un prestataire.
  - La commande n'est trouvée que si elle appartient au client connecté : changer le numéro dans l'URL donne une page 404.
  - `$viderPanier` n'est vrai qu'au premier affichage après la commande : la page charge alors `vider-panier.js`.
  - Sans paiement, la commande est annulée après 48 h par une tâche planifiée de MySQL.

## 6. Espace client (`views/compte/`)

Servies par `CompteController`. L'identifiant du client vient toujours de la session, jamais de l'URL ni du formulaire.

### [_menu.php](../views/compte/_menu.php) (partiel)

- **Rôle** : sous-menu « Mon profil / Mes commandes / Mes adresses ». **URL** : les pages `/mon-compte...`, sauf le détail d'une commande.
- **Données et formulaires** : aucun.
- **À expliquer** : `page_active()` ajoute `aria-current="page"` au lien courant, et le CSS le met en évidence.

### [tableau.php](../views/compte/tableau.php)

- **Rôle** : accueil du compte : profil, mot de passe, 5 dernières commandes. **URL** : `/mon-compte`.
- **Données** : `$client`, `$commandes`, `$saisie`.
- **Formulaires** : `POST /mon-compte/profil` (prénom, nom, téléphone) et `POST /mon-compte/mot-de-passe` (ancien, nouveau, confirmation).
- **À expliquer** : l'e-mail est affiché en `disabled`, il n'est pas modifiable. L'ancien mot de passe est exigé, pour qu'un poste laissé ouvert ne suffise pas à le changer.

### [commandes.php](../views/compte/commandes.php)

- **Rôle** : historique complet. **URL** : `/mon-compte/commandes`.
- **Données** : `$commandes`. **Formulaires** : aucun.
- **À expliquer** : le fichier ne fait que 3 lignes : titre, menu et partiel de liste, réutilisé par le tableau de bord du compte.

### [_liste_commandes.php](../views/compte/_liste_commandes.php) (partiel)

- **Rôle** : tableau des commandes (numéro, date, statut, livraison, total). **URL** : `/mon-compte` et `/mon-compte/commandes`.
- **Données** : `$commandesAffichees`, variable préparée par la vue qui l'inclut. **Formulaires** : aucun.
- **À expliquer** : le statut est un **enum** (liste fermée de valeurs, ici [StatutCommande](../src/Models/StatutCommande.php)) qui fournit le libellé français ; sa valeur sert aussi de classe CSS pour la couleur. `?->` évite une erreur quand il n'y a pas de statut de livraison.

### [commande.php](../views/compte/commande.php)

- **Rôle** : détail d'une commande et suivi de livraison. **URL** : `/mon-compte/commandes/{id}`.
- **Données** : `$commande`, `$lignes`, `$livree`.
- **Formulaire** : annulation, `POST /mon-compte/commandes/{id}/annuler`.
- **À expliquer** :
  - « Prix payé » est le prix à la date de la commande, pas le prix actuel.
  - Le bouton d'annulation n'apparaît que pour une commande en attente ou payée ; la base applique la même règle.
  - `confirm()` demande une confirmation dans le navigateur.
  - Si la commande est livrée, chaque article propose « Donner mon avis ».

### [adresses.php](../views/compte/adresses.php)

- **Rôle** : carnet d'adresses. **URL** : `/mon-compte/adresses`.
- **Données** : `$adresses`, `$saisie`.
- **Formulaires** : `POST /mon-compte/adresses/{id}/defaut`, `POST /mon-compte/adresses/{id}/retirer` et le partiel d'ajout.
- **À expliquer** : chaque action est un petit formulaire POST avec jeton, et non un lien. Le numéro d'adresse vient de l'URL, mais le serveur l'associe toujours à l'identifiant du client en session.

### [_form_adresse.php](../views/compte/_form_adresse.php) (partiel)

- **Rôle** : formulaire d'ajout d'adresse. **URL** : `/mon-compte/adresses` et `/commande/validation`.
- **Données** : `$saisie`, `$retour` (facultatif).
- **Formulaire** : `POST /mon-compte/adresses` (libellé, rue, code postal, ville, pays).
- **À expliquer** : le champ caché `retour` indique où revenir. Comme il est modifiable par l'utilisateur, le contrôleur n'accepte que deux valeurs : cela évite une **redirection ouverte** (renvoyer vers un site piégé). `autocomplete` permet au navigateur de pré-remplir les champs.

## 7. Administration (`views/admin/`)

Toutes ces pages appellent `exigerAdmin()` : un visiteur est envoyé à la connexion, un client reçoit la page 403.

### [_menu.php](../views/admin/_menu.php) (partiel)

- **Rôle** : sous-menu des huit rubriques. **URL** : les pages `/admin...`.
- **Données et formulaires** : aucun.
- **À expliquer** : même principe que le menu client ; le lien « Tableau de bord » exige une adresse exacte, sinon il serait actif sur toutes les pages `/admin/...`.

### [tableau.php](../views/admin/tableau.php)

- **Rôle** : indicateurs (chiffre d'affaires, commandes, stock, clients, avis), commandes à expédier, stocks sous 5. **URL** : `/admin`.
- **Données** : `$indicateurs`, `$aExpedier`, `$alertes`. **Formulaires** : aucun.
- **À expliquer** : les chiffres sont calculés par la base (procédure `tableauDeBord`) ; la vue les affiche. `?? 0` donne 0 si une valeur manque.

### [commandes.php](../views/admin/commandes.php)

- **Rôle** : toutes les commandes, filtrables par statut, et export **CSV** (tableau en texte, lisible par Excel). **URL** : `/admin/commandes?statut=...`.
- **Données** : `$commandes`, `$statut`, `$statuts`.
- **Formulaire** : `GET /admin/commandes/export` (dates de début et de fin), sans jeton car il ne fait que lire.
- **À expliquer** : les filtres sont de simples liens. Un statut inconnu dans l'URL est ignoré (`tryFrom` renvoie `null`, donc « Toutes »).

### [commande.php](../views/admin/commande.php)

- **Rôle** : traiter une commande : articles, paiement, livraison. **URL** : `/admin/commandes/{id}`.
- **Données** : `$commande`, `$lignes`, `$paiement`.
- **Formulaires** (selon le statut) : `POST .../expedier` (transporteur, numéro de suivi) si payée, `POST .../livrer` si expédiée, `POST .../annuler` si en attente ou payée.
- **À expliquer** : la page ne propose que l'étape suivante du cycle de vie. La carte est masquée (4 derniers chiffres).

### [paiements.php](../views/admin/paiements.php)

- **Rôle** : liste des paiements. **URL** : `/admin/paiements`.
- **Données** : `$paiements`. **Formulaires** : aucun.
- **À expliquer** : les données viennent d'une **vue SQL** (requête enregistrée qui se consulte comme une table) masquée, sans jeton de paiement ni titulaire.

### [produits.php](../views/admin/produits.php)

- **Rôle** : liste de tous les produits, y compris retirés de la vente. **URL** : `/admin/produits?q=...&categorie=...`.
- **Données** : `$produits`, `$categories`, `$recherche`, `$idCategorie`.
- **Formulaire** : filtre en `GET /admin/produits`.
- **À expliquer** : stock en rouge à 0, en orange sous 10 ; les produits retirés sont grisés.

### [produit.php](../views/admin/produit.php)

- **Rôle** : gérer un produit et voir son historique de prix et de stock. **URL** : `/admin/produits/{id}`.
- **Données** : `$produit`, `$categories`, `$historique`.
- **Formulaires** : `POST /admin/produits/{id}` (fiche), `.../prix`, `.../stock` (quantité ajoutée et motif), `.../activation` (retirer ou remettre en vente).
- **À expliquer** : prix et stock ont des formulaires séparés, parce que chaque changement est tracé dans l'historique. Un produit n'est pas supprimé mais retiré de la vente, pour garder les anciennes commandes.

### [produit_nouveau.php](../views/admin/produit_nouveau.php)

- **Rôle** : création d'un produit. **URL** : `/admin/produits/nouveau`.
- **Données** : `$categories`, `$saisie`. **Formulaire** : `POST /admin/produits`.
- **À expliquer** : en cas d'erreur, `$saisie` re-remplit les champs. Le prix accepte la virgule, convertie par le serveur.

### [_form_produit.php](../views/admin/_form_produit.php) (partiel)

- **Rôle** : champs communs à la création et à la modification (catégorie, nom, description, image). Il ne contient pas la balise `<form>` ni le jeton : c'est la page qui l'inclut qui les fournit.
- **URL** : `/admin/produits/nouveau` et `/admin/produits/{id}`.
- **Données** : `$categories`, `$valeurs`.
- **À expliquer** : écrit une seule fois, utilisé deux fois. Toutes les valeurs sont échappées, même dans les attributs `value`.

### [categories.php](../views/admin/categories.php)

- **Rôle** : modifier et créer les catégories. **URL** : `/admin/categories`.
- **Données** : `$categories`.
- **Formulaires** : `POST /admin/categories/{id}` (un par ligne) et `POST /admin/categories` (création).
- **À expliquer** : le formulaire entier est placé dans une cellule fusionnée (`colspan`), car HTML interdit un `<form>` autour d'une ligne de tableau.

### [utilisateurs.php](../views/admin/utilisateurs.php)

- **Rôle** : gérer les comptes (rôle, activation). **URL** : `/admin/utilisateurs`.
- **Données** : `$utilisateurs`, `$utilisateurConnecte`.
- **Formulaires** : `POST /admin/utilisateurs/{id}/role` et `.../activation`.
- **À expliquer** : l'administrateur ne peut pas modifier son propre compte (contrôle dans la vue **et** dans le contrôleur). Changer la liste déroulante envoie le formulaire ; sans JavaScript, un bouton « OK » apparaît (`<noscript>`). Un compte est désactivé, jamais supprimé.

### [avis.php](../views/admin/avis.php)

- **Rôle** : modération des avis. **URL** : `/admin/avis`.
- **Données** : `$avis`.
- **Formulaire** : `POST /admin/avis/{utilisateur}/{produit}/supprimer`, avec confirmation.
- **À expliquer** : un avis est identifié par le couple client et produit, d'où les deux numéros dans l'URL. Le commentaire, écrit par un client et lu par un administrateur, doit absolument passer par `e()`.

### [rapports.php](../views/admin/rapports.php)

- **Rôle** : ventes par catégorie sur un mois et alertes de stock. **URL** : `/admin/rapports?mois=...&annee=...&seuil=...`.
- **Données** : `$ventes`, `$alertes`, `$mois`, `$annee`, `$seuil`, `$erreur`.
- **Formulaires** : deux formulaires GET ; chacun transporte en champs cachés les réglages de l'autre pour ne pas les perdre.
- **À expliquer** : les deux tableaux viennent de procédures à **curseur** (parcours ligne par ligne en SQL). La vue calcule seulement le total.

## 8. Pages d'erreur (`views/erreurs/`)

Affichées dans le layout. Elles n'ont aucun formulaire et proposent un retour au catalogue. Le **code HTTP** est le numéro qui accompagne la réponse du serveur.

| Fichier | Quand | Données | À expliquer |
|---|---|---|---|
| [403.php](../views/erreurs/403.php) | un client connecté ouvre une page `/admin` | `$titre` | accès refusé : connecté, mais sans le droit |
| [404.php](../views/erreurs/404.php) | adresse inconnue, ou produit, catégorie, commande ou compte introuvable | `$titre` | une commande d'un autre client est « introuvable » : on ne révèle pas qu'elle existe |
| [405.php](../views/erreurs/405.php) | l'adresse existe, mais pas pour cette méthode (ouvrir en GET une adresse de formulaire) | aucune utilisée | le routeur indique la méthode acceptée |
| [500.php](../views/erreurs/500.php) | exception non rattrapée (aussi avec le code 400 pour une règle métier refusée) | `$titre`, `$message` | le détail technique n'est montré qu'en mode développement ([src/bootstrap.php](../src/bootstrap.php)) |

## 9. JavaScript (`public/js/`)

Du JavaScript simple, sans bibliothèque. Le **DOM** est la représentation de la page que le script lit et modifie.

### [app.js](../public/js/app.js)

- **Rôle** : chargé sur toutes les pages (`defer` : exécuté après la lecture du HTML). Cinq parties :
  1. **Panier** : l'objet `Panier` lit, ajoute, change les quantités, retire et calcule le total dans le localStorage. Il limite la quantité au stock connu, puis émet l'événement `panier:change`.
  2. **Panneau latéral** : ouverture et fermeture (croix, fond, touche Échap), affichage des lignes, compteur, remplissage du champ caché `panier`. L'événement `storage` synchronise plusieurs onglets.
  3. **Ajout au panier** : lit les attributs `data-` du bloc `data-produit`, puis affiche une notification.
  4. **Catalogue** : recherche (sans tenir compte des accents ni des majuscules), filtre « en stock », tri par nom ou par prix, en masquant et réordonnant les cartes déjà dans la page.
  5. **Formulaires POST** : désactive le bouton après l'envoi pour éviter un double paiement ; le réactive si on revient avec le bouton « précédent ».
- **URL** : toutes. **Données reçues** : attributs `data-` et localStorage.
- **Formulaire envoyé** : il n'envoie rien lui-même ; il remplit `[{"id_produit":3,"quantite":2}]` dans le formulaire du panier (`POST /commande`).
- **À expliquer** :
  - La fonction `echapper()` joue le rôle de `e()` côté navigateur, car les lignes du panier sont construites avec `innerHTML`.
  - Les vignettes n'acceptent que des URL commençant par `/` ou `https://`.
  - Le navigateur n'est jamais cru : le serveur revérifie prix, stock et quantités (99 au plus par produit, voir [Panier.php](../src/Models/Panier.php)).
  - `'use strict'` active un mode plus sévère, qui signale davantage d'erreurs.

### [vider-panier.js](../public/js/vider-panier.js)

- **Rôle** : une seule instruction, qui supprime `comptoir.panier` du localStorage.
- **URL** : `/commande/{id}/paiement`, au premier affichage après la commande.
- **Données et formulaires** : aucun.
- **À expliquer** : le panier n'est vidé que lorsque la commande est réellement enregistrée. Si elle échoue (stock insuffisant), il est conservé. Il est chargé avant `app.js`, qui affiche donc un panier vide.

## 10. Feuilles de style (`public/css/`)

Une feuille de style **CSS** décrit l'apparence. Les deux sont chargées sur toutes les pages, `style.css` puis `pages.css`. Elles ne reçoivent aucune donnée et n'envoient aucun formulaire.

### [style.css](../public/css/style.css)

- **Rôle** : la base : couleurs, typographie, boutons, en-tête, accueil, grille des produits, panneau du panier, notification, adaptation mobile.
- **Visible** : partout, surtout `/`, les pages catégorie et le panier.
- **À expliquer** :
  - Les **variables CSS** (`--accent`, `--rupture`...) définies dans `:root` permettent de changer une couleur à un seul endroit.
  - La mise en page utilise **flexbox** (alignement sur une ligne ou une colonne) et **grid** (grille) ; `auto-fill` adapte le nombre de colonnes à la largeur.
  - Les noms de classes suivent le style `bloc__element--variante` (`produit__prix`, `dispo--rupture`).
  - La règle `[hidden]` force le masquage des éléments que le script cache.

### [pages.css](../public/css/pages.css)

- **Rôle** : complète `style.css` pour le compte, la commande et l'administration : messages, cartes, formulaires, tableaux, badges de statut, menus, fiche produit, indicateurs.
- **Visible** : `/mon-compte...`, `/commande...`, `/admin...`, la fiche produit.
- **À expliquer** :
  - Le **responsive** (adaptation à la taille de l'écran) : sous 760 px, les colonnes s'empilent et les colonnes `masque-mobile` disparaissent.
  - `:focus-visible` rend visible l'élément sélectionné au clavier.
  - La classe `badge--payee`, `badge--livree`, etc. correspond à la valeur du statut en base.

## 11. Icône du site

### [public/favicon.svg](../public/favicon.svg)

- **Rôle** : la **favicon** (petite icône de l'onglet) : un « C » blanc sur un carré bleu pétrole, la couleur d'accent du site (`#0f4c5c`).
- **URL** : `/favicon.svg`, déclarée dans le `<head>` du layout.
- **Données et formulaires** : aucun.
- **À expliquer** : en SVG, une seule ligne de texte suffit et l'icône reste nette à toutes les tailles.
