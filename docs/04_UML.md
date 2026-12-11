# Diagrammes UML

## 1. Diagramme de cas d'utilisation

**Acteurs**

| Acteur | Type | Description |
|---|---|---|
| **Visiteur** | principal | Internaute non connecté. Il consulte le catalogue, prépare un panier et peut créer un compte. |
| **Client** | principal | Visiteur authentifié. Il **hérite** de tous les cas du visiteur. |
| **Administrateur** | principal | Gère le catalogue, les commandes, les livraisons et les comptes. |
| **Prestataire de paiement** | secondaire | Service externe (Stripe, PayPal) qui valide le paiement et renvoie un jeton. |
| **Planificateur** | système | Déclenche la sauvegarde quotidienne (cron) et l'annulation horaire des commandes impayées (événement MySQL). |

![Diagramme de cas d'utilisation](img/04_UML-1.png)

> Source modifiable : [img/04_UML-1.svg](img/04_UML-1.svg).

**Lecture des relations**
- **«include»** : le cas inclus est **toujours** exécuté. Passer une commande exige d'être connecté, d'avoir un panier et de choisir une adresse.
- **«extend»** : le cas étendu est **optionnel**. Le paiement peut suivre la commande (ou être fait plus tard depuis le suivi) ; le détail d'une commande s'ouvre depuis la liste ; les avis s'ouvrent depuis la fiche produit.
- **Héritage** : le client peut faire tout ce que fait le visiteur.

### Correspondance entre cas d'utilisation et base de données

| N° | Cas d'utilisation | Acteur(s) | Objet SQL utilisé |
|---|---|---|---|
| UC1 | Consulter le catalogue | Visiteur | vues `v_catalogue`, `v_categories` |
| UC2 | Parcourir une catégorie | Visiteur | procédure à curseur `afficherProduitsCategorie` |
| UC3 | Rechercher un produit | Visiteur | `rechercherProduits` |
| UC4 | Consulter la fiche d'un produit | Visiteur | vue `v_catalogue`, fonction `stockDisponible` |
| UC5 | Créer un compte | Visiteur | `inscrireUtilisateur` |
| UC6 | Se connecter | Visiteur, Administrateur | `obtenirUtilisateurParEmail` + `password_verify` en PHP ; `enregistrerEchecConnexion` et `reinitialiserEchecsConnexion` (blocage après 5 échecs, RG23) |
| UC7 | Gérer son panier | Visiteur | session PHP (aucune écriture en base avant la commande) |
| UC8 | Se déconnecter | Client, Administrateur | destruction de la session PHP |
| UC9 | Gérer son carnet d'adresses | Client | `ajouterAdresse`, `retirerAdresse`, `definirAdresseParDefaut`, `mesAdresses` |
| UC10 | Passer une commande | Client | `passerCommande` + triggers sur `details_commandes` |
| UC11 | Choisir l'adresse de livraison | Client | `mesAdresses` ; contrôle dans `passerCommande` (RG11) |
| UC12 | Payer une commande | Client, Prestataire | `enregistrerPaiement` |
| UC13 | Suivre ses commandes et livraisons | Client | `mesCommandes` (vue `v_commandes`) |
| UC14 | Consulter le détail d'une commande | Client | `detailCommande` (prix calculé par `prixALaDate`) |
| UC15 | Annuler une commande | Client, Administrateur | `annulerCommande` + trigger `trg_commandes_after_update` |
| UC16 | Gérer les catégories | Administrateur | `INSERT` / `UPDATE` sur `categories` |
| UC17 | Gérer les produits | Administrateur | `ajouterProduit`, `modifierPrix`, `reapprovisionnerProduit`, `UPDATE produits` pour désactiver (historisé par trigger) |
| UC18 | Consulter l'historique d'un produit | Administrateur | table `historique_produits` |
| UC19 | Consulter les commandes | Administrateur | vues `v_commandes`, `v_details_commandes` |
| UC20 | Expédier une commande | Administrateur | `expedierCommande` |
| UC21 | Confirmer une livraison | Administrateur | `confirmerLivraison` |
| UC22 | Consulter les paiements | Administrateur | vue `v_paiements_securises` |
| UC23 | Gérer les comptes utilisateurs | Administrateur | vue `v_utilisateurs`, `UPDATE (role, actif)` sur `utilisateurs` |
| UC24 | Consulter les alertes de stock | Administrateur | curseur `alerteStockFaible` |
| UC25 | Consulter le rapport des ventes | Administrateur | curseur `rapportVentesMensuel`, fonction `nbCommandesClient` |
| UC26 | Exporter les commandes en CSV | Administrateur | `exporterCommandesCSV` / `rapportDetailsCommandes` |
| UC27 | Sauvegarder la base | Planificateur | `scripts/backup.sh` (`mysqldump` + cron) |
| UC28 | Gérer son profil et son mot de passe | Client | `modifierProfil`, `changerMotDePasse` (ancien mot de passe vérifié en PHP) |
| UC29 | Donner un avis sur un produit reçu | Client | `donnerAvis` + trigger `trg_avis_before_insert` (RG22) |
| UC30 | Consulter les avis d'un produit | Visiteur | `avisProduit`, `noteMoyenne`, colonnes `note_moyenne` et `nb_avis` de `v_catalogue` |
| UC31 | Consulter le tableau de bord | Administrateur | `tableauDeBord` |
| UC32 | Modérer les avis | Administrateur | `DELETE` sur `avis` |
| UC33 | Annuler les commandes impayées depuis 48 h | Planificateur | événement `evt_annuler_commandes_impayees` → `annulerCommandesImpayees` (RG21) |

## 2. Diagramme de classes (modèle du domaine)

Ce diagramme sert de base aux **classes PHP** de l'application (programmation orientée objet). Les méthodes portent le **nom des procédures et fonctions MySQL** qui les implémentent. Les méthodes suivies de `$` sont statiques : elles portent sur l'ensemble des objets, pas sur un seul.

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
        -int tentativesEchec
        -DateTime verrouilleJusqua
        +inscrireUtilisateur() int
        +obtenirUtilisateurParEmail(email)$ Utilisateur
        +modifierProfil(nom, prenom, telephone) void
        +changerMotDePasse(nouveauHash) void
        +ajouterAdresse(adresse, libelle) int
        +retirerAdresse(adresse) void
        +definirAdresseParDefaut(adresse) void
        +mesAdresses() CarnetAdresse[]
        +donnerAvis(produit, note, commentaire) void
        +mesCommandes() Commande[]
        +nbCommandesClient() int
    }

    class CarnetAdresse {
        <<classe d'association>>
        -string libelle
        -bool parDefaut
        -DateTime dateAjout
    }

    class Adresse {
        -int idAdresse
        -string rue
        -string codePostal
        -string ville
        -string pays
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
        +prixALaDate(date) decimal
        +modifierPrix(nouveauPrix) void
        +reapprovisionnerProduit(quantite, motif) void
        +noteMoyenne() decimal
        +avisProduit() Avis[]
        +rechercherProduits(terme)$ Produit[]
        +alerteStockFaible(seuil)$ Produit[]
    }

    class Commande {
        -int idCommande
        -DateTime dateCommande
        -StatutCommande statut
        -decimal montantTotal
        +passerCommande(articles) int
        +annulerCommande() void
        +expedierCommande(transporteur, numeroSuivi) void
        +confirmerLivraison() void
        +totalCommande() decimal
        +exporterCommandesCSV(debut, fin)$ string
        +annulerCommandesImpayees(delaiHeures)$ int
        +tableauDeBord()$ Indicateurs
    }

    class LigneCommande {
        -int quantite
        +prixUnitaire() decimal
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

    class Avis {
        <<classe d'association>>
        -int note
        -string commentaire
        -DateTime dateAvis
    }

    class HistoriqueProduit {
        -TypeModification typeModification
        -decimal ancienneValeur
        -decimal nouvelleValeur
        -string motif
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
    class TypeModification {
        <<enumeration>>
        STOCK
        PRIX
    }

    Utilisateur "1" *-- "0..*" CarnetAdresse : possède
    CarnetAdresse "0..*" --> "1" Adresse : désigne
    Utilisateur "1" -- "0..*" Commande : passe
    Commande "0..*" --> "1" Adresse : livrée à
    Commande "1" *-- "1..*" LigneCommande : contient
    LigneCommande "0..*" --> "1" Produit : concerne
    Categorie "1" o-- "0..*" Produit : regroupe
    Commande "1" -- "0..1" Paiement : réglée par
    Commande "1" *-- "1" Livraison : suivie par
    Produit "1" *-- "0..*" HistoriqueProduit : historise
    Utilisateur "1" *-- "0..*" Avis : donne
    Avis "0..*" --> "1" Produit : note

    Utilisateur ..> Role
    Commande ..> StatutCommande
    Paiement ..> MethodePaiement
    Paiement ..> StatutPaiement
    Livraison ..> StatutLivraison
    HistoriqueProduit ..> TypeModification
```

**Lecture des relations**
- **Classes d'association** : `CarnetAdresse` porte les attributs de l'association n-n entre `Utilisateur` et `Adresse` (libellé, adresse par défaut). Un utilisateur a 0 à n adresses, une adresse a 0 à n utilisateurs. De même, `Avis` porte la note et le commentaire de l'association n-n entre `Utilisateur` et `Produit`.
- **Composition** (losange plein) : la partie n'existe pas sans le tout. Les lignes, la livraison, le carnet d'adresses et l'historique disparaissent avec leur parent.
- **Agrégation** (losange vide) : une catégorie regroupe des produits, mais un produit a sa propre existence.
- **Association simple** : une commande référence un client, une adresse et un paiement, sans en être propriétaire.
- **Méthode calculée** : `LigneCommande.prixUnitaire()` n'est pas un attribut. Le prix appartient à `Produit` ; la ligne le calcule avec `Produit.prixALaDate(dateCommande)`.

## 3. Diagramme d'états : cycle de vie d'une commande

Ce diagramme correspond à la règle RG14, appliquée par le trigger `trg_commandes_before_update` : **toute transition absente du diagramme est refusée**.

```mermaid
stateDiagram-v2
    [*] --> en_attente : passerCommande()
    en_attente --> payee : enregistrerPaiement()
    payee --> expediee : expedierCommande()
    expediee --> livree : confirmerLivraison()
    en_attente --> annulee : annulerCommande()<br>ou 48 h sans paiement
    payee --> annulee : annulerCommande() + remboursement
    livree --> [*]
    annulee --> [*]

    note right of annulee
        Trigger : remise en stock
        + paiement « rembourse »
    end note
    note right of expediee
        Livraison mise à jour
        en même temps (RG20)
        Annulation refusée
    end note
```
