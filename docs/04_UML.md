# Diagrammes UML

## 1. Diagramme de cas d'utilisation

| Acteur | Description |
|---|---|
| **Visiteur** | Internaute non connecté : consulte le catalogue, remplit un panier, crée un compte |
| **Client** | Visiteur connecté. Il **hérite** de tous les cas du visiteur |
| **Administrateur** | Gère les produits, les commandes et les livraisons |

![Diagramme de cas d'utilisation](img/04_UML-1.png)

> Source modifiable : [img/04_UML-1.svg](img/04_UML-1.svg).

- **«include»** : le cas inclus est toujours exécuté (passer une commande exige d'être connecté).
- **«extend»** : le cas est optionnel (payer peut suivre la commande, ou être fait plus tard).

### Correspondance entre cas d'utilisation et base de données

| N° | Cas d'utilisation | Acteur | Objet SQL utilisé |
|---|---|---|---|
| UC1 | Consulter le catalogue | Visiteur | vues `v_categories`, `v_catalogue` |
| UC2 | Parcourir une catégorie | Visiteur | procédure à curseur `afficherProduitsCategorie` |
| UC3 | Voir la fiche d'un produit | Visiteur | vue `v_catalogue` |
| UC4 | Gérer son panier | Visiteur | aucun : le panier reste dans le navigateur |
| UC5 | Créer un compte | Visiteur | `inscrireUtilisateur` |
| UC6 | Se connecter | Visiteur, Administrateur | `obtenirUtilisateurParEmail` puis `password_verify` en PHP |
| UC7 | Passer une commande | Client | `passerCommande` et triggers |
| UC8 | Payer une commande | Client | `enregistrerPaiement`, `totalCommande` |
| UC9 | Suivre ses commandes et livraisons | Client | `mesCommandes`, `detailCommande` |
| UC10 | Annuler une commande | Client | `annulerCommande` et trigger d'annulation |
| UC11 | Ajouter un produit | Administrateur | `ajouterProduit` |
| UC12 | Modifier un produit, le retirer de la vente | Administrateur | `UPDATE produits` |
| UC13 | Consulter les alertes de stock | Administrateur | curseur `alerteStockFaible` |
| UC14 | Consulter les commandes | Administrateur | vues `v_commandes`, `v_details_commandes`, `v_paiements_securises` |
| UC15 | Expédier une commande | Administrateur | `expedierCommande` |
| UC16 | Confirmer une livraison | Administrateur | `confirmerLivraison` |
| UC17 | Exporter les commandes en CSV | Administrateur | `exporterCommandesCSV` |

La sauvegarde quotidienne (`scripts/backup.sh`, lancée par cron) n'est pas un cas d'utilisation du site : c'est une tâche d'exploitation.

## 2. Diagramme de classes

Il correspond aux classes PHP de `src/Models/` (programmation orientée objet). Les méthodes portent le nom des procédures MySQL qu'elles appellent. Les méthodes suivies de `$` sont statiques.

```mermaid
classDiagram
    direction LR

    class Utilisateur {
        -int idUtilisateur
        -string nom
        -string prenom
        -string email
        -Role role
        +inscrireUtilisateur(nom, prenom, email, motDePasse)$ Utilisateur
        +authentifier(email, motDePasse)$ Utilisateur
    }

    class Categorie {
        -int idCategorie
        -string nom
        -string description
        +toutes()$ Categorie[]
        +afficherProduitsCategorie() Produit[]
    }

    class Produit {
        -int idProduit
        -string nom
        -string description
        -decimal prix
        -int stock
        -string imageUrl
        -bool actif
        +ajouterProduit()$ int
        +modifier(categorie, nom, description, image, prix, stock) void
        +definirActif(actif) void
        +alerteStockFaible(seuil)$ Produit[]
    }

    class Commande {
        -int idCommande
        -DateTime dateCommande
        -StatutCommande statut
        -decimal montantTotal
        +passerCommande(client, adresse, panier)$ int
        +payer(methode, titulaire) void
        +annulerCommande(client) void
        +expedierCommande(transporteur, numeroSuivi) void
        +confirmerLivraison() void
        +exporterCommandesCSV(debut, fin)$ string[]
    }

    class Panier {
        -map quantites
        +depuisJson(json)$ Panier
        +total() decimal
        +versJson() string
    }

    class LigneCommande {
        -int quantite
        -decimal prixUnitaire
        +sousTotal() decimal
    }

    class Paiement {
        -decimal montant
        -MethodePaiement methode
        -StatutPaiement statut
        +enregistrerPaiement()$ void
        +carteMasquee() string
    }

    class Livraison {
        -string transporteur
        -string numeroSuivi
        -StatutLivraison statut
    }

    class StatutCommande {
        <<enumeration>>
        EN_ATTENTE
        PAYEE
        EXPEDIEE
        LIVREE
        ANNULEE
    }

    Utilisateur "1" -- "0..*" Commande : passe
    Commande "1" *-- "1..*" LigneCommande : contient
    LigneCommande "0..*" --> "1" Produit : concerne
    Categorie "1" o-- "0..*" Produit : regroupe
    Commande "1" -- "0..1" Paiement : réglée par
    Commande "1" *-- "1" Livraison : suivie par
    Panier ..> Commande : devient
    Commande ..> StatutCommande
```

- **Composition** (losange plein) : la partie n'existe pas sans le tout (lignes et livraison d'une commande).
- **Agrégation** (losange vide) : une catégorie regroupe des produits qui ont leur propre existence.
- **Panier** n'a pas de table : c'est un objet temporaire, transformé en commande.

## 3. Diagramme d'états : cycle de vie d'une commande

Chaque transition est faite par une procédure qui exige l'état de départ (`UPDATE ... WHERE statut = ...`). Aucun compte de l'application n'a le droit de modifier la table `commandes` directement : **une transition absente du diagramme est impossible**.

```mermaid
stateDiagram-v2
    [*] --> en_attente : passerCommande()
    en_attente --> payee : enregistrerPaiement()
    payee --> expediee : expedierCommande()
    expediee --> livree : confirmerLivraison()
    en_attente --> annulee : annulerCommande()
    payee --> annulee : annulerCommande() + remboursement
    livree --> [*]
    annulee --> [*]

    note right of annulee
        Trigger : remise en stock
        + paiement « rembourse »
    end note
```
