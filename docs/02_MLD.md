# Modèle Logique de Données (MLD)

## 1. Règles de passage du MCD au MLD

| Règle Merise | Application dans le projet |
|---|---|
| Chaque **entité** devient une **table** ; son identifiant devient la **clé primaire**. | Les 6 entités deviennent 6 tables. |
| Une association **(x,n)-(1,1)** disparaît : la clé du côté **n** devient une **clé étrangère** du côté **(1,1)**. | PASSER et APPARTENIR. |
| Une association **(x,n)-(x,n)** devient une **table**, dont la clé primaire réunit les deux clés étrangères et qui porte les attributs de l'association. | CONTENIR devient **details_commandes** (`quantite`, `prix_unitaire`). |
| Une association **(0,1)-(1,1)** ou **(1,1)-(1,1)** : clé étrangère du côté **(1,1)**, avec une contrainte **UNIQUE**. | RÉGLER : `paiements.id_commande`. SUIVRE : `livraisons.id_commande`. |

On obtient **7 tables**.

## 2. Schéma relationnel

> **Gras souligné** = clé primaire, **#** = clé étrangère.

- **utilisateurs** (<ins>**id_utilisateur**</ins>, nom, prenom, email, mot_de_passe_hash, role, actif, date_creation)
- **categories** (<ins>**id_categorie**</ins>, nom, description)
- **produits** (<ins>**id_produit**</ins>, #id_categorie, nom, description, prix, stock, image_url, actif)
- **commandes** (<ins>**id_commande**</ins>, #id_utilisateur, date_commande, statut, montant_total)
- **details_commandes** (<ins>**#id_commande, #id_produit**</ins>, quantite, prix_unitaire)
- **paiements** (<ins>**id_paiement**</ins>, #id_commande, montant, methode, statut, jeton_paiement, carte_4_derniers, titulaire, date_paiement)
- **livraisons** (<ins>**id_livraison**</ins>, #id_commande, rue, code_postal, ville, transporteur, numero_suivi, statut, date_expedition, date_livraison)

### Clés étrangères et comportement à la suppression

| Clé étrangère | Référence | ON DELETE | Raison |
|---|---|---|---|
| produits.id_categorie | categories | RESTRICT | On ne vide pas une catégorie par accident. |
| commandes.id_utilisateur | utilisateurs | RESTRICT | Un client qui a commandé n'est pas effacé. |
| details_commandes.id_commande | commandes | CASCADE | Les lignes font partie de la commande. |
| details_commandes.id_produit | produits | RESTRICT | Un produit vendu ne peut pas être supprimé. |
| paiements.id_commande | commandes | RESTRICT | Traçabilité comptable. |
| livraisons.id_commande | commandes | CASCADE | Le suivi suit la commande. |

## 3. Diagramme

```mermaid
erDiagram
    UTILISATEURS ||--o{ COMMANDES : "passe"
    CATEGORIES ||--o{ PRODUITS : "regroupe"
    COMMANDES ||--|{ DETAILS_COMMANDES : "contient"
    PRODUITS ||--o{ DETAILS_COMMANDES : "figure dans"
    COMMANDES ||--o| PAIEMENTS : "réglée par"
    COMMANDES ||--|| LIVRAISONS : "suivie par"

    UTILISATEURS {
        int id_utilisateur PK
        varchar nom
        varchar prenom
        varchar email UK
        varchar mot_de_passe_hash
        enum role "admin | client"
        boolean actif
        datetime date_creation
    }
    CATEGORIES {
        int id_categorie PK
        varchar nom UK
        varchar description
    }
    PRODUITS {
        int id_produit PK
        int id_categorie FK
        varchar nom
        text description
        decimal prix "CHECK >= 0"
        int stock "CHECK >= 0"
        varchar image_url
        boolean actif
    }
    COMMANDES {
        int id_commande PK
        int id_utilisateur FK
        datetime date_commande
        enum statut
        decimal montant_total "maj par trigger"
    }
    DETAILS_COMMANDES {
        int id_commande PK,FK
        int id_produit PK,FK
        int quantite "CHECK > 0"
        decimal prix_unitaire "prix payé"
    }
    PAIEMENTS {
        int id_paiement PK
        int id_commande FK,UK
        decimal montant
        enum methode
        enum statut
        varchar jeton_paiement
        char carte_4_derniers
        varchar titulaire
        datetime date_paiement
    }
    LIVRAISONS {
        int id_livraison PK
        int id_commande FK,UK
        varchar rue
        varchar code_postal
        varchar ville
        varchar transporteur
        varchar numero_suivi
        enum statut
        datetime date_expedition
        datetime date_livraison
    }
```

## 4. Vérification de la normalisation

| Forme normale | Vérification |
|---|---|
| **1FN** | Tous les attributs sont atomiques. Les articles d'une commande sont des lignes de `details_commandes`, pas une liste dans un champ. L'adresse est découpée en rue, code postal et ville. |
| **2FN** | Dans `details_commandes` (clé composée), `quantite` et `prix_unitaire` dépendent de **toute** la clé : de la commande **et** du produit. Le nom du produit, qui ne dépend que du produit, reste dans `produits`. |
| **3FN** | Aucun attribut non-clé ne dépend d'un autre attribut non-clé. Le nom de la catégorie est dans `categories`, pas recopié dans `produits`. |
| **Exception contrôlée** | `commandes.montant_total` peut se recalculer à partir des lignes. Il est stocké pour afficher vite les listes, et tenu à jour par le trigger `trg_details_after_insert`. |

`paiements.montant` n'est pas une redondance : c'est la somme réellement encaissée à la date du paiement.
