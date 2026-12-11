# Modèle Logique de Données (MLD)

## 1. Règles de passage du MCD au MLD

| Règle Merise | Application dans le projet |
|---|---|
| Chaque **entité** devient une **table**, et son identifiant devient la **clé primaire**. | Les 8 entités deviennent 8 tables. |
| Une association **(x,n) — (1,1)** disparaît : la clé primaire du côté **n** est ajoutée comme **clé étrangère** du côté **(1,1)**. | PASSER, ÊTRE LIVRÉE À, APPARTENIR, HISTORISER. |
| Une association **(x,n) — (x,n)** devient une **table**. Sa clé primaire combine les deux clés étrangères, et elle porte les attributs de l'association. | POSSÉDER devient **utilisateurs_adresses** (`libelle`, `par_defaut`, `date_ajout`). CONTENIR devient **details_commandes** (`quantite`). NOTER devient **avis** (`note`, `commentaire`, `date_avis`). |
| Une association **(0,1) — (1,1)** ou **(1,1) — (1,1)** : la clé étrangère est placée du côté **(1,1)**, avec une contrainte **UNIQUE**. | RÉGLER : `paiements.id_commande UNIQUE`. SUIVRE : `livraisons.id_commande UNIQUE`. |

On obtient **11 tables** : 8 issues des entités et 3 issues des associations n-n.

## 2. Schéma relationnel (notation textuelle)

> **Gras souligné** = clé primaire, **#** = clé étrangère.

- **utilisateurs** (<ins>**id_utilisateur**</ins>, nom, prenom, email, mot_de_passe_hash, telephone, role, actif, date_creation, tentatives_echec, verrouille_jusqua)
- **adresses** (<ins>**id_adresse**</ins>, rue, code_postal, ville, pays)
- **utilisateurs_adresses** (<ins>**#id_utilisateur, #id_adresse**</ins>, libelle, par_defaut, date_ajout)
- **categories** (<ins>**id_categorie**</ins>, nom, description)
- **produits** (<ins>**id_produit**</ins>, #id_categorie, nom, description, prix, stock, image_url, actif, date_ajout)
- **commandes** (<ins>**id_commande**</ins>, #id_utilisateur, #id_adresse_livraison, date_commande, statut, montant_total)
- **details_commandes** (<ins>**#id_commande, #id_produit**</ins>, quantite)
- **paiements** (<ins>**id_paiement**</ins>, #id_commande, montant, methode, statut, jeton_paiement, carte_4_derniers, titulaire, date_paiement)
- **livraisons** (<ins>**id_livraison**</ins>, #id_commande, transporteur, numero_suivi, statut, date_expedition, date_livraison)
- **historique_produits** (<ins>**id_historique**</ins>, #id_produit, type_modification, ancienne_valeur, nouvelle_valeur, motif, date_modification)
- **avis** (<ins>**#id_utilisateur, #id_produit**</ins>, note, commentaire, date_avis)

> `adresses` porte une contrainte **UNIQUE (rue, code_postal, ville, pays)** : une adresse n'est enregistrée qu'une fois, puis partagée.

### Clés étrangères et comportement à la suppression

| Clé étrangère | Référence | ON DELETE | Raison |
|---|---|---|---|
| utilisateurs_adresses.id_utilisateur | utilisateurs | CASCADE | Le carnet d'adresses disparaît avec le compte. |
| utilisateurs_adresses.id_adresse | adresses | RESTRICT | Une adresse encore utilisée par un client n'est pas supprimée. |
| produits.id_categorie | categories | RESTRICT | On ne vide pas une catégorie par accident. |
| commandes.id_utilisateur | utilisateurs | RESTRICT | Les factures doivent être conservées (RG4). |
| commandes.id_adresse_livraison | adresses | RESTRICT | On garde l'adresse réelle de livraison. |
| details_commandes.id_commande | commandes | CASCADE | Les lignes font partie de la commande. |
| details_commandes.id_produit | produits | RESTRICT | Un produit vendu ne peut pas être supprimé (RG7). |
| paiements.id_commande | commandes | RESTRICT | Traçabilité comptable. |
| livraisons.id_commande | commandes | CASCADE | Le suivi suit la commande. |
| historique_produits.id_produit | produits | CASCADE | Audit lié au produit. |
| avis.id_utilisateur | utilisateurs | CASCADE | Les avis disparaissent avec le compte. |
| avis.id_produit | produits | CASCADE | Les avis disparaissent avec le produit. |

## 3. Diagramme

```mermaid
erDiagram
    UTILISATEURS ||--o{ UTILISATEURS_ADRESSES : "possède"
    ADRESSES ||--o{ UTILISATEURS_ADRESSES : "partagée par"
    UTILISATEURS ||--o{ COMMANDES : "passe"
    ADRESSES ||--o{ COMMANDES : "adresse de livraison"
    CATEGORIES ||--o{ PRODUITS : "regroupe"
    COMMANDES ||--|{ DETAILS_COMMANDES : "contient"
    PRODUITS ||--o{ DETAILS_COMMANDES : "figure dans"
    COMMANDES ||--o| PAIEMENTS : "réglée par"
    COMMANDES ||--|| LIVRAISONS : "suivie par"
    PRODUITS ||--o{ HISTORIQUE_PRODUITS : "historise"
    UTILISATEURS ||--o{ AVIS : "donne"
    PRODUITS ||--o{ AVIS : "reçoit"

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
        tinyint tentatives_echec "RG23"
        datetime verrouille_jusqua "RG23"
    }
    ADRESSES {
        int id_adresse PK
        varchar rue "UK avec cp, ville, pays"
        varchar code_postal
        varchar ville
        varchar pays
    }
    UTILISATEURS_ADRESSES {
        int id_utilisateur PK,FK
        int id_adresse PK,FK
        varchar libelle
        boolean par_defaut
        datetime date_ajout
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
        int id_commande PK,FK
        int id_produit PK,FK
        int quantite "CHECK > 0"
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
    HISTORIQUE_PRODUITS {
        int id_historique PK
        int id_produit FK
        enum type_modification "stock | prix"
        decimal ancienne_valeur
        decimal nouvelle_valeur
        varchar motif
        datetime date_modification
    }
    AVIS {
        int id_utilisateur PK,FK
        int id_produit PK,FK
        tinyint note "CHECK 1 à 5"
        varchar commentaire
        datetime date_avis
    }
```

## 4. Vérification de la normalisation

| Forme normale | Vérification |
|---|---|
| **1FN** | Tous les attributs sont atomiques. Les lignes d'une commande sont dans `details_commandes`, pas dans une liste stockée dans un seul champ. |
| **2FN** | Dans les trois tables à clé composée, chaque attribut dépend de **toute** la clé : `quantite` dépend du couple (commande, produit) ; `libelle` et `par_defaut` dépendent du couple (client, adresse) ; `note` et `commentaire` dépendent du couple (client, produit). Le prix, qui ne dépend que du produit, a été retiré de `details_commandes` et reste dans `produits`. |
| **3FN** | Aucun attribut non-clé ne dépend d'un autre attribut non-clé. Par exemple, le nom de la catégorie est dans `categories`, pas recopié dans `produits` ; la rue et la ville sont dans `adresses`, pas recopiées pour chaque client. |
| **Exception contrôlée** | `commandes.montant_total` est calculable à partir des lignes et de l'historique des prix. Il est stocké pour les performances (listes de commandes) et tenu à jour par le trigger `trg_details_after_insert`. |

## 5. Retrouver le prix payé

Le prix n'étant stocké que dans `produits`, le prix payé pour une commande passée est reconstitué par la fonction **`prixALaDate(id_produit, date_commande)`** :

1. on cherche dans `historique_produits` le **premier changement de prix postérieur** à la date de la commande ;
2. s'il existe, le prix payé est son **ancienne valeur** ;
3. sinon, le prix n'a pas changé depuis : c'est le **prix actuel** du produit.

`commandes.date_commande` et `historique_produits.date_modification` sont enregistrées à la microseconde pour éviter toute ambiguïté entre une commande et un changement de prix survenus dans la même seconde.
