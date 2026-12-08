# Diagrammes UML

## 1. Diagramme de cas d'utilisation

**Acteurs**

| Acteur | Description |
|---|---|
| **Visiteur** | Internaute non connecté. Il consulte le catalogue et peut créer un compte. |
| **Client** | Visiteur authentifié. Il **hérite** de tous les cas du visiteur. |
| **Administrateur** | Gère le catalogue, les commandes et les livraisons. |
| **Planificateur (cron)** | Acteur système qui déclenche la sauvegarde quotidienne. |

```mermaid
flowchart LR
    V(("👤<br>Visiteur"))
    C(("👤<br>Client"))
    A(("👤<br>Administrateur"))
    S(("⏱<br>Planificateur<br>cron"))

    subgraph SYS["Système de gestion des commandes en ligne"]
        direction TB
        UC1(["Consulter le catalogue"])
        UC2(["Parcourir une catégorie"])
        UC3(["Créer un compte"])
        UC4(["Se connecter"])
        UC5(["Gérer son panier"])
        UC6(["Passer une commande"])
        UC7(["Payer une commande"])
        UC8(["Gérer ses adresses"])
        UC9(["Suivre ses commandes et livraisons"])
        UC10(["Annuler une commande"])
        UC11(["Gérer les produits et catégories"])
        UC12(["Gérer les commandes et livraisons"])
        UC13(["Consulter les alertes de stock"])
        UC14(["Consulter le rapport des ventes"])
        UC15(["Exporter les commandes en CSV"])
        UC16(["Gérer les comptes utilisateurs"])
        UC17(["Sauvegarder la base"])
    end

    V --- UC1
    V --- UC2
    V --- UC3
    V --- UC4
    V --- UC5
    C -. "hérite de" .-> V
    C --- UC6
    C --- UC7
    C --- UC8
    C --- UC9
    C --- UC10
    UC4 --- A
    UC10 --- A
    UC11 --- A
    UC12 --- A
    UC13 --- A
    UC14 --- A
    UC15 --- A
    UC16 --- A
    UC17 --- S

    UC6 -. "«include»" .-> UC4
    UC6 -. "«include»" .-> UC5
    UC7 -. "«extend»" .-> UC6
    UC2 -. "«extend»" .-> UC1

    classDef acteur fill:#fff,stroke:#1f4e79,stroke-width:2px;
    classDef uc fill:#eef4fb,stroke:#1f4e79;
    class V,C,A,S acteur;
    class UC1,UC2,UC3,UC4,UC5,UC6,UC7,UC8,UC9,UC10,UC11,UC12,UC13,UC14,UC15,UC16,UC17 uc;
```

### Correspondance entre cas d'utilisation et base de données

| Cas d'utilisation | Objet SQL utilisé |
|---|---|
| Consulter le catalogue | vues `v_catalogue`, `v_categories` |
| Parcourir une catégorie | procédure à curseur `afficherProduitsCategorie` |
| Créer un compte / Se connecter | `inscrireUtilisateur`, `obtenirUtilisateurParEmail` |
| Passer une commande | `passerCommande` + triggers sur `details_commandes` |
| Payer une commande | `enregistrerPaiement` |
| Gérer ses adresses | `ajouterAdresse`, `mesAdresses` |
| Suivre ses commandes | `mesCommandes`, `detailCommande` |
| Annuler une commande | `annulerCommande` + trigger `trg_commandes_after_update` |
| Gérer les produits | `ajouterProduit`, `UPDATE produits` (trigger d'audit) |
| Alertes de stock | curseur `alerteStockFaible` |
| Rapport des ventes | curseur `rapportVentesMensuel` |
| Exporter en CSV | `exporterCommandesCSV` / `rapportDetailsCommandes` |
| Sauvegarder la base | `scripts/backup.sh` (`mysqldump` + cron) |

## 2. Diagramme de classes (modèle du domaine)

Les méthodes portent le **nom des procédures et fonctions MySQL** qui les implémentent. Les méthodes soulignées (`$`) sont statiques : elles portent sur l'ensemble des objets, pas sur un seul.

```mermaid
classDiagram
    direction LR

    class Utilisateur {
        -int idUtilisateur
        -string nom
        -string prenom
        -string email
        -string motDePasseHash
        -string telephone
        -Role role
        -bool actif
        -DateTime dateCreation
        +inscrireUtilisateur() int
        +obtenirUtilisateurParEmail(email)
        +mesCommandes() Commande[]
        +nbCommandesClient() int
    }

    class Adresse {
        -int idAdresse
        -string libelle
        -string rue
        -string codePostal
        -string ville
        -string pays
        -bool parDefaut
        +ajouterAdresse() int
    }

    class Categorie {
        -int idCategorie
        -string nom
        -string description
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
        -DateTime dateAjout
        +ajouterProduit() int
        +stockDisponible() int
        +alerteStockFaible(seuil)$ Produit[]
    }

    class Commande {
        -int idCommande
        -DateTime dateCommande
        -StatutCommande statut
        -decimal montantTotal
        +passerCommande(articles) int
        +annulerCommande() void
        +totalCommande() decimal
        +exporterCommandesCSV(debut, fin)$ string
    }

    class LigneCommande {
        -int quantite
        -decimal prixUnitaire
        +sousTotal() decimal
    }

    class Paiement {
        -int idPaiement
        -decimal montant
        -MethodePaiement methode
        -StatutPaiement statut
        -string jetonPaiement
        -string carte4Derniers
        -string titulaire
        -DateTime datePaiement
        +enregistrerPaiement() void
        +carteMasquee() string
    }

    class Livraison {
        -int idLivraison
        -string transporteur
        -string numeroSuivi
        -StatutLivraison statut
        -DateTime dateExpedition
        -DateTime dateLivraison
    }

    class MouvementStock {
        -int ancienStock
        -int nouveauStock
        -string motif
        -DateTime dateMouvement
    }

    class ChangementPrix {
        -decimal ancienPrix
        -decimal nouveauPrix
        -DateTime dateModification
    }

    class Role {
        <<enumeration>>
        ADMIN
        CLIENT
    }
    class StatutCommande {
        <<enumeration>>
        EN_ATTENTE
        PAYEE
        EXPEDIEE
        LIVREE
        ANNULEE
    }
    class MethodePaiement {
        <<enumeration>>
        CARTE
        PAYPAL
        VIREMENT
    }
    class StatutPaiement {
        <<enumeration>>
        EN_ATTENTE
        ACCEPTE
        REFUSE
        REMBOURSE
    }
    class StatutLivraison {
        <<enumeration>>
        EN_PREPARATION
        EXPEDIEE
        EN_TRANSIT
        LIVREE
    }

    Utilisateur "1" *-- "0..*" Adresse : possède
    Utilisateur "1" -- "0..*" Commande : passe
    Commande "0..*" --> "1" Adresse : livrée à
    Commande "1" *-- "1..*" LigneCommande : contient
    LigneCommande "0..*" --> "1" Produit : concerne
    Categorie "1" o-- "0..*" Produit : regroupe
    Commande "1" -- "0..1" Paiement : réglée par
    Commande "1" *-- "1" Livraison : suivie par
    Produit "1" *-- "0..*" MouvementStock : historise
    Produit "1" *-- "0..*" ChangementPrix : historise

    Utilisateur ..> Role
    Commande ..> StatutCommande
    Paiement ..> MethodePaiement
    Paiement ..> StatutPaiement
    Livraison ..> StatutLivraison
```

**Lecture des relations**
- **Composition** (losange plein) : la partie n'existe pas sans le tout. Les lignes, la livraison et les adresses sont supprimées en cascade avec leur parent.
- **Agrégation** (losange vide) : une catégorie regroupe des produits, mais un produit a sa propre existence.
- **Association simple** : une commande référence un client et un paiement, sans en être propriétaire.

## 3. Diagramme d'états : cycle de vie d'une commande

Ce diagramme correspond à la règle RG14, appliquée par le trigger `trg_commandes_before_update`.

```mermaid
stateDiagram-v2
    [*] --> en_attente : passerCommande()
    en_attente --> payee : enregistrerPaiement()
    payee --> expediee : admin expédie le colis
    expediee --> livree : colis reçu
    en_attente --> annulee : annulerCommande()
    payee --> annulee : annulerCommande() + remboursement
    livree --> [*]
    annulee --> [*]

    note right of annulee
        Trigger : remise en stock
        + paiement « rembourse »
    end note
    note right of expediee
        Annulation refusée
        (SIGNAL 45000)
    end note
```
