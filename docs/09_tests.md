# Tests, avec captures

Les scénarios sont rejoués dans un vrai navigateur (Chrome piloté par script) sur une base neuve. Les captures montrent l'écran obtenu.

**Résultat : 24 scénarios réussis sur 24.**

| N° | Scénario | Règle | Résultat |
|---|---|---|---|
| T01 | Inscription réussie | RG1, RG2 | ✅ |
| T02 | E-mail déjà utilisé | RG2 | ✅ |
| T03 | Mauvais mot de passe | Authentification | ✅ |
| T04 | Injection SQL sans effet | Requêtes préparées | ✅ |
| T05 | Formulaire sans jeton CSRF | Sécurité CSRF | ✅ |
| T06 | Ajout au panier et total | Panier | ✅ |
| T07 | Panier falsifié refusé par le serveur | Contrôle serveur | ✅ |
| T08 | Prix falsifié ignoré | RG8 | ✅ |
| T09 | Visiteur renvoyé vers la connexion | Accès | ✅ |
| T10 | Passer une commande | RG7, RG9, RG10 | ✅ |
| T11 | Paiement simulé | RG12, RG13 | ✅ |
| T12 | Annulation et remise en stock | RG10, RG14 | ✅ |
| T13 | Stock insuffisant : tout ou rien | RG9 | ✅ |
| T14 | Commande d'un autre client invisible | Confidentialité | ✅ |
| T15 | Espace admin interdit à un client | Rôles | ✅ |
| T16 | Alerte de stock faible | Curseur alerteStockFaible | ✅ |
| T17 | Ajout d'un produit | Procédure ajouterProduit | ✅ |
| T18 | Prix négatif refusé | RG4 | ✅ |
| T19 | Changement de prix sans toucher aux anciennes commandes | RG8 | ✅ |
| T20 | Retrait de la vente | RG5 | ✅ |
| T21 | Expédition d'une commande payée | RG11, RG16 | ✅ |
| T22 | Confirmation de livraison | RG11, RG16 | ✅ |
| T23 | Export CSV des commandes | Étape 9 du sujet | ✅ |
| T24 | Catalogue sur un écran étroit | Ergonomie | ✅ |

## Comptes et sécurité

### T01. Inscription réussie

- **Règle vérifiée :** RG1, RG2
- **Ce qu'on fait :** Créer un compte avec une adresse nouvelle.
- **Attendu :** Le compte est créé avec le rôle client, mot de passe haché.
- **Obtenu :** conforme

![T01 : Inscription réussie](img/tests/T01.jpg)

### T02. E-mail déjà utilisé

- **Règle vérifiée :** RG2
- **Ce qu'on fait :** S'inscrire avec l'adresse d'Alice.
- **Attendu :** Refus : adresse déjà utilisée.
- **Obtenu :** conforme

![T02 : E-mail déjà utilisé](img/tests/T02.jpg)

### T03. Mauvais mot de passe

- **Règle vérifiée :** Authentification
- **Ce qu'on fait :** Se connecter avec un mot de passe faux.
- **Attendu :** Message générique, pas de connexion.
- **Obtenu :** conforme

![T03 : Mauvais mot de passe](img/tests/T03.jpg)

### T04. Injection SQL sans effet

- **Règle vérifiée :** Requêtes préparées
- **Ce qu'on fait :** Se connecter avec l'e-mail ' OR '1'='1' -- .
- **Attendu :** Connexion refusée, aucune erreur SQL.
- **Obtenu :** conforme

![T04 : Injection SQL sans effet](img/tests/T04.jpg)

### T05. Formulaire sans jeton CSRF

- **Règle vérifiée :** Sécurité CSRF
- **Ce qu'on fait :** Modifier le jeton caché du formulaire, puis l'envoyer.
- **Attendu :** L'envoi est refusé.
- **Obtenu :** conforme

![T05 : Formulaire sans jeton CSRF](img/tests/T05.jpg)

## Panier

### T06. Ajout au panier et total

- **Règle vérifiée :** Panier
- **Ce qu'on fait :** Ajouter deux produits, puis ouvrir le panier.
- **Attendu :** Deux lignes et le total sont affichés.
- **Obtenu :** conforme

![T06 : Ajout au panier et total](img/tests/T06.jpg)

### T07. Panier falsifié refusé par le serveur

- **Règle vérifiée :** Contrôle serveur
- **Ce qu'on fait :** Modifier le champ caché pour envoyer 999 exemplaires.
- **Attendu :** Le panier entier est refusé.
- **Obtenu :** conforme

![T07 : Panier falsifié refusé par le serveur](img/tests/T07.jpg)

### T08. Prix falsifié ignoré

- **Règle vérifiée :** RG8
- **Ce qu'on fait :** Mettre le prix à 0,01 € dans le navigateur, puis commander.
- **Attendu :** La validation affiche le vrai prix.
- **Obtenu :** conforme

![T08 : Prix falsifié ignoré](img/tests/T08.jpg)

### T09. Visiteur renvoyé vers la connexion

- **Règle vérifiée :** Accès
- **Ce qu'on fait :** Commander sans être connecté.
- **Attendu :** La page de connexion s'affiche.
- **Obtenu :** conforme

![T09 : Visiteur renvoyé vers la connexion](img/tests/T09.jpg)

## Commande et paiement

### T10. Passer une commande

- **Règle vérifiée :** RG7, RG9, RG10
- **Ce qu'on fait :** Commander 2 tablettes et saisir l'adresse.
- **Attendu :** Commande créée, stock diminué de 2.
- **Obtenu :** conforme

![T10 : Passer une commande](img/tests/T10.jpg)

### T11. Paiement simulé

- **Règle vérifiée :** RG12, RG13
- **Ce qu'on fait :** Saisir le titulaire et payer.
- **Attendu :** Commande « Payée » ; 4 chiffres de carte seulement en base.
- **Obtenu :** conforme

![T11 : Paiement simulé](img/tests/T11.jpg)

### T12. Annulation et remise en stock

- **Règle vérifiée :** RG10, RG14
- **Ce qu'on fait :** Annuler la commande et confirmer.
- **Attendu :** « Annulée » (commande et livraison), stock rétabli, paiement remboursé.
- **Obtenu :** conforme

![T12 : Annulation et remise en stock](img/tests/T12.jpg)

### T13. Stock insuffisant : tout ou rien

- **Règle vérifiée :** RG9
- **Ce qu'on fait :** Commander 5 exemplaires d'un produit qui n'en a qu'un.
- **Attendu :** Message « Stock insuffisant », aucune commande créée.
- **Obtenu :** conforme

![T13 : Stock insuffisant : tout ou rien](img/tests/T13.jpg)

### T14. Commande d'un autre client invisible

- **Règle vérifiée :** Confidentialité
- **Ce qu'on fait :** Alice ouvre l'adresse d'une commande de Karim.
- **Attendu :** Page « introuvable ».
- **Obtenu :** conforme

![T14 : Commande d'un autre client invisible](img/tests/T14.jpg)

## Administration

### T15. Espace admin interdit à un client

- **Règle vérifiée :** Rôles
- **Ce qu'on fait :** Alice ouvre /admin/commandes.
- **Attendu :** Accès refusé (403).
- **Obtenu :** conforme

![T15 : Espace admin interdit à un client](img/tests/T15.jpg)

### T16. Alerte de stock faible

- **Règle vérifiée :** Curseur alerteStockFaible
- **Ce qu'on fait :** Déplier la liste « Stock faible » des produits.
- **Attendu :** Chaque produit est nommé, avec la quantité à commander.
- **Obtenu :** conforme

![T16 : Alerte de stock faible](img/tests/T16.jpg)

### T17. Ajout d'un produit

- **Règle vérifiée :** Procédure ajouterProduit
- **Ce qu'on fait :** Ajouter « Lampe de test » à 12,50 €.
- **Attendu :** Le produit est créé.
- **Obtenu :** conforme

![T17 : Ajout d'un produit](img/tests/T17.jpg)

### T18. Prix négatif refusé

- **Règle vérifiée :** RG4
- **Ce qu'on fait :** Mettre le prix d'un produit à -5.
- **Attendu :** Refus avec un message.
- **Obtenu :** conforme

![T18 : Prix négatif refusé](img/tests/T18.jpg)

### T19. Changement de prix sans toucher aux anciennes commandes

- **Règle vérifiée :** RG8
- **Ce qu'on fait :** Passer le prix de la tablette à 399 €.
- **Attendu :** Les totaux des commandes passées ne changent pas.
- **Obtenu :** conforme

![T19 : Changement de prix sans toucher aux anciennes commandes](img/tests/T19.jpg)

### T20. Retrait de la vente

- **Règle vérifiée :** RG5
- **Ce qu'on fait :** Retirer un produit de la vente, puis ouvrir sa page publique.
- **Attendu :** La page publique n'existe plus.
- **Obtenu :** conforme

![T20 : Retrait de la vente](img/tests/T20.jpg)

### T21. Expédition d'une commande payée

- **Règle vérifiée :** RG11, RG16
- **Ce qu'on fait :** Expédier la commande n° 1.
- **Attendu :** Commande et livraison « expédiées ».
- **Obtenu :** conforme

![T21 : Expédition d'une commande payée](img/tests/T21.jpg)

### T22. Confirmation de livraison

- **Règle vérifiée :** RG11, RG16
- **Ce qu'on fait :** Confirmer la livraison de la commande n° 1.
- **Attendu :** Statut « Livrée ».
- **Obtenu :** conforme

![T22 : Confirmation de livraison](img/tests/T22.jpg)

### T23. Export CSV des commandes

- **Règle vérifiée :** Étape 9 du sujet
- **Ce qu'on fait :** Demander l'export d'une période.
- **Attendu :** Un fichier CSV est produit par la procédure.
- **Obtenu :** conforme

![T23 : Export CSV des commandes](img/tests/T23.jpg)

## Affichage sur téléphone

### T24. Catalogue sur un écran étroit

- **Règle vérifiée :** Ergonomie
- **Ce qu'on fait :** Ouvrir une catégorie sur 390 px de large.
- **Attendu :** La page tient dans la largeur.
- **Obtenu :** conforme

![T24 : Catalogue sur un écran étroit](img/tests/T24.jpg)

Début du fichier CSV obtenu :

```
id_commande;date_commande;client;statut;produit;quantite;prix_unitaire;sous_total
1;2026-12-14 10:56:45;"Alice Martin";livree;"Smartphone Nova X 128 Go";1;599.00;599.00
1;2026-12-14 10:56:45;"Alice Martin";livree;"Coque silicone universelle";2;14.90;29.80
2;2026-12-14 10:56:45;"Karim Benali";expediee;"Casque Bluetooth réduction de bruit";1;179.00;179.00
```

## Tests de la base seule

### Règles de gestion (compte root)

`database/tests/test_scenarios.sql` : chaque erreur ci-dessous est **attendue**.

```
ERROR 1644 (45000) at line 12: Le prix doit être positif
ERROR 1644 (45000) at line 13: Catégorie inexistante
ERROR 1644 (45000) at line 17: Catégorie inexistante
ERROR 1644 (45000) at line 22: Stock insuffisant pour le produit #101 (demandé : 50, disponible : 3)
ERROR 1644 (45000) at line 24: Adresse de livraison incomplète
ERROR 1644 (45000) at line 25: Le panier est vide ou invalide
ERROR 1644 (45000) at line 36: Seule une commande payée peut être expédiée
ERROR 1644 (45000) at line 37: Cette commande n'est pas en attente de paiement
ERROR 1644 (45000) at line 42: Cette commande ne peut pas être annulée
ERROR 1644 (45000) at line 43: Seule une commande expédiée peut être livrée
ERROR 1644 (45000) at line 46: Cette adresse e-mail est déjà utilisée
ERROR 1644 (45000) at line 47: Commande introuvable
ERROR 1644 (45000) at line 51: Période invalide
```

### Droits (compte app_client)

`database/tests/test_privileges.sql` : tous les accès interdits sont refusés.

```
ERROR 1142 (42000) at line 12: SELECT command denied to user 'app_client'@'localhost' for table 'utilisateurs'
ERROR 1142 (42000) at line 13: SELECT command denied to user 'app_client'@'localhost' for table 'paiements'
ERROR 1142 (42000) at line 14: SELECT command denied to user 'app_client'@'localhost' for table 'v_paiements_securises'
ERROR 1142 (42000) at line 15: UPDATE command denied to user 'app_client'@'localhost' for table 'produits'
ERROR 1370 (42000) at line 16: execute command denied to user 'app_client'@'%' for routine 'ecommerce.ajouterProduit'
ERROR 1370 (42000) at line 17: execute command denied to user 'app_client'@'%' for routine 'ecommerce.expedierCommande'
ERROR 1370 (42000) at line 18: execute command denied to user 'app_client'@'%' for routine 'ecommerce.exporterCommandesCSV'
```

### Sécurité renforcée (15/12/2026)

Base neuve + site local de test, comptes de démonstration.

| Vérification | Résultat |
|---|---|
| 5 mauvais mots de passe puis le bon | « Trop de tentatives de connexion. Réessayez dans 15 minute(s). » |
| Dépôt d'un faux PNG (texte renommé) | refusé : « seuls les PDF, PNG et JPEG sont acceptés » |
| Dépôt d'un fichier de 2,2 Mo | refusé : « le fichier dépasse 2 Mo » |
| Envoi sans fichier | refusé : « Choisissez au moins un fichier » |
| Dépôt d'un PNG valide | « Dossier complet » ; le bandeau disparaît |
| Approuver un dossier incomplet | refusé par la base |
| Curseur de relance (délai 0, puis 3) | 1 relance créée, 2 e-mails envoyés dans Mailpit, aucun doublon au second passage |
| Page de pièce ou journal sans être administrateur | redirection vers la connexion (visiteur), 403 (fournisseur) |
| Ouverture d'une pièce | journalisée `justificatif_consulte`, en-têtes `nosniff` et CSP `sandbox` |
| Droits du compte client sur journal, pièces, notifications | refusés (`test_privileges.sql`) |
| Migration d'une ancienne base | 12 tables, 37 routines, 7 triggers, 8 vues ; données conservées ; 2e passage : « Déjà migrée » |
| Agent de sauvegarde : aller-retour chiffré | identique ; mauvaise phrase, fichier altéré, dump tronqué, clé d'hôte inconnue : refusés |
| Index `idx_commandes_statut` sur 300 000 lignes | 63,6 ms → 0,08 ms |

### Sauvegarde (étape 10)

`DOCKER_CONTAINER=ecommerce-db ./scripts/backup.sh`

```
[2026-12-14 10:59:11] Début de la sauvegarde de ecommerce
[2026-12-14 10:59:13] OK : backups/ecommerce_2026-12-14_105910.sql.gz (12K)
```
