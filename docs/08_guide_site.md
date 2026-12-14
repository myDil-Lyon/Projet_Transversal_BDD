# Visite du site en images

Comptoir, avec les données de démonstration. Chaque écran indique le fichier qui le produit et ce que fait la base.

Pour lancer le site : `docker compose up -d`, puis http://localhost:8080.

## Visiteur

### 1. Accueil

Les 10 catégories et leur nombre de produits.

- **Vue :** `views/catalogue/accueil.php`
- **Côté base :** vue `v_categories`

![Accueil](img/guide/01.jpg)

### 2. Une catégorie

Photos, prix, disponibilité, recherche, filtre et tri.

- **Vue :** `views/catalogue/categorie.php`
- **Côté base :** procédure à **curseur** `afficherProduitsCategorie`

![Une catégorie](img/guide/02.jpg)

### 3. Fiche d'un produit

Détail et ajout au panier.

- **Vue :** `views/catalogue/produit.php`
- **Côté base :** vue `v_catalogue`

![Fiche d'un produit](img/guide/03.jpg)

### 4. Le panier

Panneau latéral. Le panier reste dans le navigateur.

- **Vue :** `views/layout.php et public/js/app.js`
- **Côté base :** rien n'est écrit avant la commande

![Le panier](img/guide/04.jpg)

### 5. Créer un compte

Le mot de passe est haché avant d'arriver dans la base.

- **Vue :** `views/auth/inscription.php`
- **Côté base :** `inscrireUtilisateur`

![Créer un compte](img/guide/05.jpg)

### 6. Connexion

Un seul message d'erreur, que l'e-mail ou le mot de passe soit faux.

- **Vue :** `views/auth/connexion.php`
- **Côté base :** `obtenirUtilisateurParEmail`, puis `password_verify`

![Connexion](img/guide/06.jpg)

## Client

### 7. Valider la commande

Récapitulatif et adresse de livraison.

- **Vue :** `views/commande/validation.php`
- **Côté base :** les prix sont relus dans `v_catalogue`

![Valider la commande](img/guide/07.jpg)

### 8. Paiement

Paiement simulé : aucun numéro de carte n'est demandé.

- **Vue :** `views/commande/paiement.php`
- **Côté base :** `passerCommande` vient de créer la commande ; les triggers ont mis le stock à jour

![Paiement](img/guide/08.jpg)

### 9. Détail et suivi d'une commande

Prix payé, statut, livraison, annulation possible.

- **Vue :** `views/compte/commande.php`
- **Côté base :** `enregistrerPaiement`, `detailCommande`

![Détail et suivi d'une commande](img/guide/09.jpg)

### 10. Mes commandes

Toutes les commandes du client connecté.

- **Vue :** `views/compte/commandes.php`
- **Côté base :** `mesCommandes`

![Mes commandes](img/guide/10.jpg)

## Administrateur

### 11. Les commandes

Filtre par statut et export CSV.

- **Vue :** `views/admin/commandes.php`
- **Côté base :** vue `v_commandes`, `exporterCommandesCSV`

![Les commandes](img/guide/11.jpg)

### 12. Une commande à expédier

Articles, paiement masqué et expédition.

- **Vue :** `views/admin/commande.php`
- **Côté base :** `v_paiements_securises`, `expedierCommande`

![Une commande à expédier](img/guide/12.jpg)

### 13. Les produits

Liste complète et alerte de stock faible.

- **Vue :** `views/admin/produits.php`
- **Côté base :** curseur `alerteStockFaible`

![Les produits](img/guide/13.jpg)

### 14. Modifier un produit

Fiche, prix, stock, retrait de la vente.

- **Vue :** `views/admin/produit.php`
- **Côté base :** `UPDATE produits` (droit du `role_admin`)

![Modifier un produit](img/guide/14.jpg)

### 15. Ajouter un produit

Formulaire d'ajout au catalogue.

- **Vue :** `views/admin/produit_nouveau.php`
- **Côté base :** `ajouterProduit`

![Ajouter un produit](img/guide/15.jpg)
