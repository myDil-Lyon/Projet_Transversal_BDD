# Le code de l'interface, fichier par fichier

Ce document explique tout ce que le navigateur affiche : les pages (`views/`), les scripts (`public/js/`), les styles (`public/css/`). Le PHP côté serveur et le SQL sont dans [06_code_back.md](06_code_back.md).

## 1. Comment une page est construite

1. Toutes les adresses arrivent dans [public/index.php](../public/index.php). Les fichiers réels (CSS, JS, images) sont servis directement.
2. Le **routeur** associe une **route** (`GET /produit/{id}`) à une fonction. **GET** lit une page, **POST** envoie un formulaire qui modifie quelque chose.
3. Le **contrôleur** vérifie les droits, demande les données aux modèles, choisit une vue.
4. La **vue** est un fichier PHP qui contient surtout du HTML. Elle ne parle jamais à la base.
5. Le HTML de la vue est inséré dans le **gabarit** [views/layout.php](../views/layout.php) (en-tête, pied de page, panier).

Toutes les vues reçoivent `$utilisateurConnecte`, `$messagesFlash` (messages affichés une seule fois) et `$saisie` (champs déjà tapés, sans les mots de passe).

### Les trois protections à connaître par cœur

- **Échappement `e()`** : contre le **XSS** (du JavaScript glissé dans un texte et exécuté chez un autre). Les caractères `< > & " '` deviennent du texte inoffensif.
- **Jeton CSRF `champ_csrf()`** : contre un autre site qui ferait envoyer un formulaire à votre insu. Chaque formulaire `POST` contient un jeton secret que le serveur compare.
- **Redirection après un POST** (code 303) : rafraîchir la page ne renvoie pas le formulaire.

### Où vit le panier

Dans le **localStorage** du navigateur (clé `comptoir.panier`), géré par [app.js](../public/js/app.js). Rien n'est écrit en base avant la commande. Le navigateur n'envoie que des identifiants et des quantités ; **le serveur relit les prix**.

## 2. Le gabarit et les partiels

| Fichier | Rôle | À savoir dire |
|---|---|---|
| [layout.php](../views/layout.php) | en-tête, messages, contenu, pied de page, panneau panier | le lien « Administration » n'est qu'un affichage : la vraie protection est `exigerAdmin()` ; la déconnexion est un `POST` avec jeton |
| [partials/flash.php](../views/partials/flash.php) | messages de succès, d'erreur, d'information | `role="alert"` pour les erreurs (lecteurs d'écran) |
| [partials/icones.php](../views/partials/icones.php) | icônes SVG, photo d'un produit | photo : `image_url`, sinon `img/produits/{id}.jpg/.webp/.png`, sinon une icône |

## 3. Catalogue (`views/catalogue/`)

| Fichier | URL | Contenu | À savoir dire |
|---|---|---|---|
| [accueil.php](../views/catalogue/accueil.php) | `/` | les 10 catégories | boucle `foreach`, textes échappés |
| [categorie.php](../views/catalogue/categorie.php) | `/categorie/{id}` | grille des produits, filtre, tri | données préparées par le **curseur** ; le filtre agit en JavaScript sans recharger |
| [produit.php](../views/catalogue/produit.php) | `/produit/{id}` | fiche d'un produit | `nl2br(e(...))` : échapper **avant** de transformer les retours à la ligne |
| [credits_photos.php](../views/catalogue/credits_photos.php) | `/credits-photos` | auteurs et licences des photos | les licences libres imposent de citer l'auteur |

## 4. Connexion et inscription (`views/auth/`)

| Fichier | URL | Formulaire | À savoir dire |
|---|---|---|---|
| [connexion.php](../views/auth/connexion.php) | `/connexion` | e-mail, mot de passe | l'e-mail est re-rempli après une erreur, jamais le mot de passe |
| [inscription.php](../views/auth/inscription.php) | `/inscription` | prénom, nom, e-mail, mot de passe confirmé | `required` et `minlength` aident, mais le serveur revérifie tout |

## 5. Commande (`views/commande/`)

Réservé aux personnes connectées.

### [validation.php](../views/commande/validation.php) (`/commande/validation`)

Récapitulatif du panier et **adresse de livraison** (rue, code postal, ville). Les prix sont relus dans le catalogue. Une alerte s'affiche si la quantité dépasse le stock ; le refus définitif vient de la base, qui annule toute la commande.

### [paiement.php](../views/commande/paiement.php) (`/commande/{id}/paiement`)

Choix du moyen de paiement et nom du titulaire. Le paiement est **simulé** : aucun numéro de carte n'est demandé. La commande n'est trouvée que si elle appartient au client connecté. Au premier affichage, la page charge `vider-panier.js`.

## 6. Espace client (`views/compte/`)

| Fichier | URL | Contenu | À savoir dire |
|---|---|---|---|
| [commandes.php](../views/compte/commandes.php) | `/mon-compte` | liste des commandes et état de livraison | la valeur du statut sert aussi de classe CSS pour la couleur |
| [commande.php](../views/compte/commande.php) | `/mon-compte/commandes/{id}` | articles, suivi, payer ou annuler | « Prix payé » est le prix au moment de l'achat ; le bouton d'annulation n'apparaît que si elle est possible |

## 7. Administration (`views/admin/`)

Toutes ces pages appellent `exigerAdmin()` : un visiteur est envoyé à la connexion, un client reçoit la page 403.

| Fichier | URL | Contenu | À savoir dire |
|---|---|---|---|
| [_menu.php](../views/admin/_menu.php) | partiel | Commandes, Produits | `aria-current` marque la page courante |
| [commandes.php](../views/admin/commandes.php) | `/admin/commandes` | toutes les commandes, filtre par statut, export CSV | les filtres sont de simples liens (`GET`) |
| [commande.php](../views/admin/commande.php) | `/admin/commandes/{id}` | articles, paiement masqué, expédier, livrer | seule l'étape suivante du cycle est proposée |
| [produits.php](../views/admin/produits.php) | `/admin/produits` | tous les produits, alerte de stock faible | l'alerte vient du second curseur |
| [produit.php](../views/admin/produit.php) | `/admin/produits/{id}` | modifier, retirer de la vente | un produit vendu n'est jamais supprimé |
| [produit_nouveau.php](../views/admin/produit_nouveau.php) | `/admin/produits/nouveau` | ajouter un produit | le prix accepte la virgule |
| [_form_produit.php](../views/admin/_form_produit.php) | partiel | champs communs aux deux formulaires | écrit une fois, utilisé deux fois |

## 8. Pages d'erreur (`views/erreurs/`)

| Fichier | Quand |
|---|---|
| [403.php](../views/erreurs/403.php) | un client ouvre une page d'administration |
| [404.php](../views/erreurs/404.php) | adresse inconnue, ou commande d'un autre client (on ne révèle pas qu'elle existe) |
| [405.php](../views/erreurs/405.php) | l'adresse existe, mais pas pour cette méthode |
| [500.php](../views/erreurs/500.php) | erreur non prévue ; le détail n'apparaît qu'en développement |

## 9. JavaScript (`public/js/`)

Du JavaScript simple, sans bibliothèque.

### [app.js](../public/js/app.js)

1. **Panier** : lire, ajouter, changer les quantités, retirer, calculer le total (localStorage).
2. **Panneau latéral** : ouverture, fermeture (croix, fond, Échap), compteur.
3. **Ajout au panier** : lit les attributs `data-` de la carte du produit.
4. **Catalogue** : recherche dans la page (sans tenir compte des accents), filtre « en stock », tri.
5. **Formulaires** : bouton désactivé après l'envoi, pour éviter un double paiement.

**À savoir dire :** `echapper()` joue le rôle de `e()` côté navigateur. Les limites (99 par produit) sont revérifiées par [Panier.php](../src/Models/Panier.php).

### [vider-panier.js](../public/js/vider-panier.js)

Une instruction : efface le panier **après** l'enregistrement de la commande. Si la commande échoue, le panier est conservé.

## 10. Styles et icône

| Fichier | Rôle |
|---|---|
| [style.css](../public/css/style.css) | base : couleurs (variables CSS), typographie, boutons, en-tête, grille des produits, panier, mobile |
| [pages.css](../public/css/pages.css) | compte, commande et administration : messages, cartes, formulaires, tableaux, badges de statut |
| [favicon.svg](../public/favicon.svg) | icône de l'onglet |

**À savoir dire :** **flexbox** aligne sur une ligne ou une colonne, **grid** fait une grille. Sous 760 px, les colonnes s'empilent (**responsive**). `:focus-visible` montre l'élément sélectionné au clavier.
