# Modèle Logique de Données (MLD)

## 1. Règles de passage du MCD au MLD

| Règle Merise | Application dans le projet |
|---|---|
| Chaque **entité** devient une **table**, et son identifiant devient la **clé primaire**. | Les 9 entités deviennent 9 tables. |
| Une association **(x,n) — (1,1)** disparaît : la clé primaire du côté **n** est ajoutée comme **clé étrangère** du côté **(1,1)**. | POSSÉDER, PASSER, ÊTRE LIVRÉE À, APPARTENIR, TRACER STOCK, TRACER PRIX. |
| Une association **(x,n) — (x,n)** devient une **table**. Sa clé primaire combine les deux clés étrangères, et elle porte les attributs de l'association. | CONTENIR devient **details_commandes** (`quantite`, `prix_unitaire`). |
| Une association **(0,1) — (1,1)** ou **(1,1) — (1,1)** : la clé étrangère est placée du côté **(1,1)**, avec une contrainte **UNIQUE**. | RÉGLER : `paiements.id_commande UNIQUE`. SUIVRE : `livraisons.id_commande UNIQUE`. |

> Pour `details_commandes`, on utilise une clé technique `id_detail`, plus une contrainte **UNIQUE (id_commande, id_produit)** qui joue le rôle de clé candidate. Cela simplifie les références depuis PHP, sans perdre la garantie d'unicité.

## 2. Schéma relationnel (notation textuelle)

> **Gras souligné** = clé primaire, **#** = clé étrangère.

- **utilisateurs** (<ins>**id_utilisateur**</ins>, nom, prenom, email, mot_de_passe_hash, telephone, role, actif, date_creation)
- **adresses** (<ins>**id_adresse**</ins>, #id_utilisateur, libelle, rue, code_postal, ville, pays, par_defaut)
- **categories** (<ins>**id_categorie**</ins>, nom, description)
- **produits** (<ins>**id_produit**</ins>, #id_categorie, nom, description, prix, stock, image_url, actif, date_ajout)
- **commandes** (<ins>**id_commande**</ins>, #id_utilisateur, #id_adresse_livraison, date_commande, statut, montant_total)
- **details_commandes** (<ins>**id_detail**</ins>, #id_commande, #id_produit, quantite, prix_unitaire)
- **paiements** (<ins>**id_paiement**</ins>, #id_commande, montant, methode, statut, jeton_paiement, carte_4_derniers, titulaire, date_paiement)
- **livraisons** (<ins>**id_livraison**</ins>, #id_commande, transporteur, numero_suivi, statut, date_expedition, date_livraison)
- **historique_stock** (<ins>**id_historique**</ins>, #id_produit, ancien_stock, nouveau_stock, motif, date_mouvement)
- **journal_prix** (<ins>**id_journal**</ins>, #id_produit, ancien_prix, nouveau_prix, date_modification)

### Clés étrangères et comportement à la suppression

| Clé étrangère | Référence | ON DELETE | Raison |
|---|---|---|---|
| adresses.id_utilisateur | utilisateurs | CASCADE | Une adresse n'a pas d'existence propre. |
| produits.id_categorie | categories | RESTRICT | On ne vide pas une catégorie par accident. |
| commandes.id_utilisateur | utilisateurs | RESTRICT | Les factures doivent être conservées (RG4). |
| commandes.id_adresse_livraison | adresses | RESTRICT | On garde l'adresse réelle de livraison. |
| details_commandes.id_commande | commandes | CASCADE | Les lignes font partie de la commande. |
| details_commandes.id_produit | produits | RESTRICT | Un produit vendu ne peut pas être supprimé (RG7). |
| paiements.id_commande | commandes | RESTRICT | Traçabilité comptable. |
| livraisons.id_commande | commandes | CASCADE | Le suivi suit la commande. |
| historique_stock.id_produit | produits | CASCADE | Audit lié au produit. |
| journal_prix.id_produit | produits | CASCADE | Audit lié au produit. |

## 3. Diagramme

```mermaid
erDiagram
    UTILISATEURS ||--o{ ADRESSES : "possède"
    UTILISATEURS ||--o{ COMMANDES : "passe"
    ADRESSES ||--o{ COMMANDES : "adresse de livraison"
    CATEGORIES ||--o{ PRODUITS : "regroupe"
    COMMANDES ||--|{ DETAILS_COMMANDES : "contient"
    PRODUITS ||--o{ DETAILS_COMMANDES : "figure dans"
    COMMANDES ||--o| PAIEMENTS : "réglée par"
    COMMANDES ||--|| LIVRAISONS : "suivie par"
    PRODUITS ||--o{ HISTORIQUE_STOCK : "trace"
    PRODUITS ||--o{ JOURNAL_PRIX : "trace"

    UTILISATEURS {
        int id_utilisateur PK
        varchar nom
        varchar prenom
        varchar email UK
        varchar mot_de_passe_hash
        varchar telephone
        enum role "admin | client"
        boolean actif
        datetime date_creation
    }
    ADRESSES {
        int id_adresse PK
        int id_utilisateur FK
        varchar libelle
        varchar rue
        varchar code_postal
        varchar ville
        varchar pays
        boolean par_defaut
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
        datetime date_ajout
    }
    COMMANDES {
        int id_commande PK
        int id_utilisateur FK
        int id_adresse_livraison FK
        datetime date_commande
        enum statut
        decimal montant_total "maj par trigger"
    }
    DETAILS_COMMANDES {
        int id_detail PK
        int id_commande FK "UK avec id_produit"
        int id_produit FK
        int quantite "CHECK > 0"
        decimal prix_unitaire "prix fige"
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
        varchar transporteur
        varchar numero_suivi
        enum statut
        datetime date_expedition
        datetime date_livraison
    }
    HISTORIQUE_STOCK {
        int id_historique PK
        int id_produit FK
        int ancien_stock
        int nouveau_stock
        varchar motif
        datetime date_mouvement
    }
    JOURNAL_PRIX {
        int id_journal PK
        int id_produit FK
        decimal ancien_prix
        decimal nouveau_prix
        datetime date_modification
    }
```

## 4. Vérification de la normalisation

| Forme normale | Vérification |
|---|---|
| **1FN** | Tous les attributs sont atomiques. Les lignes d'une commande sont dans `details_commandes`, pas dans une liste stockée dans un seul champ. |
| **2FN** | Dans `details_commandes`, `quantite` et `prix_unitaire` dépendent du couple (commande, produit) entier. Aucun attribut ne dépend d'une partie seulement de la clé. |
| **3FN** | Aucun attribut non-clé ne dépend d'un autre attribut non-clé. Par exemple, le nom de la catégorie est dans `categories`, pas recopié dans `produits`. |
| **Exception contrôlée** | `commandes.montant_total` est calculable à partir des lignes. Il est stocké pour les performances (listes de commandes) et tenu à jour par le trigger `trg_details_after_insert`. `details_commandes.prix_unitaire` n'est **pas** une redondance : c'est le prix **historique**, qui peut différer de `produits.prix`. |
