# Modèle Logique de Données (MLD)

## 1. Règles de passage du MCD au MLD

| Règle Merise | Application dans le projet |
|---|---|
| Chaque **entité** devient une **table** ; son identifiant devient la **clé primaire**. | Les 7 entités deviennent 7 tables. |
| Une association **(x,n)-(1,1)** disparaît : la clé du côté **n** devient une **clé étrangère** du côté **(1,1)**. | PASSER et APPARTENIR. |
| Une association **(x,n)-(0,1)** : clé étrangère du côté **(0,1)**, qui peut rester **vide** (NULL). | PROPOSER : `produits.id_fournisseur`. |
| Une entité à **identifiant relatif** reprend la clé de l'entité dont elle dépend : sa clé primaire est aussi une clé étrangère. | ÊTRE : `fournisseurs.id_utilisateur`. |
| Une association **(x,n)-(x,n)** devient une **table**, dont la clé primaire réunit les deux clés étrangères et qui porte les attributs de l'association. | CONTENIR devient **details_commandes** (`quantite`, `prix_unitaire`). |
| Une association **(0,1)-(1,1)** ou **(1,1)-(1,1)** : clé étrangère du côté **(1,1)**, avec une contrainte **UNIQUE**. | RÉGLER : `paiements.id_commande`. SUIVRE : `livraisons.id_commande`. |

On obtient **8 tables** métier. Quatre tables techniques s'y ajoutent pour la sécurité (`justificatifs`, `notifications`, `journal_audit`, `tentatives_connexion`) : voir [12_securite_procedures_et_sauvegarde.md](12_securite_procedures_et_sauvegarde.md).

## 2. Schéma relationnel

> **Gras souligné** = clé primaire, **#** = clé étrangère.

- **utilisateurs** (<ins>**id_utilisateur**</ins>, nom, prenom, email, mot_de_passe_hash, role, actif, date_creation)
- **fournisseurs** (<ins>**#id_utilisateur**</ins>, nom_boutique, justification, statut, date_demande, jeton_invitation, invitation_expire)
- **categories** (<ins>**id_categorie**</ins>, nom, description)
- **produits** (<ins>**id_produit**</ins>, #id_categorie, nom, description, prix, stock, image_url, actif, #id_fournisseur, validation, motif_refus)
- **commandes** (<ins>**id_commande**</ins>, #id_utilisateur, date_commande, statut, montant_total)
- **details_commandes** (<ins>**#id_commande, #id_produit**</ins>, quantite, prix_unitaire)
- **paiements** (<ins>**id_paiement**</ins>, #id_commande, montant, methode, statut, jeton_paiement, carte_4_derniers, titulaire, date_paiement)
- **livraisons** (<ins>**id_livraison**</ins>, #id_commande, rue, code_postal, ville, transporteur, numero_suivi, statut, date_expedition, date_livraison)

### Clés étrangères et comportement à la suppression

| Clé étrangère | Référence | ON DELETE | Raison |
|---|---|---|---|
| produits.id_categorie | categories | RESTRICT | On ne vide pas une catégorie par accident. |
| fournisseurs.id_utilisateur | utilisateurs | CASCADE | La boutique n'existe pas sans son compte. |
| produits.id_fournisseur | fournisseurs | RESTRICT | Une boutique qui a des produits n'est pas effacée. |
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
    UTILISATEURS ||--o| FOURNISSEURS : "est"
    FOURNISSEURS |o--o{ PRODUITS : "propose"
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
        enum role "admin | client | fournisseur"
        boolean actif
        datetime date_creation
    }
    FOURNISSEURS {
        int id_utilisateur PK,FK
        varchar nom_boutique UK
        varchar justification
        enum statut "en_attente | approuve | refuse"
        datetime date_demande
        char jeton_invitation UK "empreinte SHA-256"
        datetime invitation_expire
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
        int id_fournisseur FK "NULL : Comptoir"
        enum validation
        varchar motif_refus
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
| **3FN** | Aucun attribut non-clé ne dépend d'un autre attribut non-clé. Le nom de la catégorie est dans `categories` et celui de la boutique dans `fournisseurs`, pas recopiés dans `produits`. Les informations de boutique ont leur propre table : elles ne laissent pas de colonnes vides chez les clients. |
| **Exception contrôlée** | `commandes.montant_total` peut se recalculer à partir des lignes. Il est stocké pour afficher vite les listes, et tenu à jour par le trigger `trg_details_after_insert`. |

`paiements.montant` n'est pas une redondance : c'est la somme réellement encaissée à la date du paiement.
