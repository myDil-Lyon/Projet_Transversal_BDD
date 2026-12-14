# Diagrammes de séquence

Les échanges suivent l'architecture du projet :

```
Navigateur → public/index.php (Router) → Contrôleur → Modèle → Database (PDO) → MySQL
```

PHP se connecte avec le compte **app_client**, **app_admin** ou **app_fournisseur** selon la zone du site, et n'envoie que des **requêtes préparées**.

## 1. Inscription et connexion

```mermaid
sequenceDiagram
    autonumber
    actor V as Visiteur
    participant C as AuthController (PHP)
    participant DB as MySQL (app_client)

    V->>C: POST /inscription (nom, prénom, e-mail, mot de passe, jeton CSRF)
    C->>C: Vérifie le jeton CSRF et la robustesse du mot de passe
    C->>C: hash = password_hash(mot de passe)
    C->>DB: CALL inscrireUtilisateur(nom, prénom, e-mail, hash, @id)
    alt E-mail invalide ou déjà utilisé
        DB-->>C: SIGNAL 45000
        C-->>V: Formulaire réaffiché avec le message
    else Compte créé
        C->>DB: CALL obtenirUtilisateurParEmail(e-mail)
        DB-->>C: compte et hash
        C->>C: password_verify, nouvel identifiant de session
        C-->>V: Connecté
    end
```

À la connexion (`POST /connexion`), le même chemin est suivi à partir de `obtenirUtilisateurParEmail`. Le message d'échec ne dit pas si c'est l'e-mail ou le mot de passe qui est faux.

## 2. Passer une commande

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant C as CommandeController (PHP)
    participant P as passerCommande
    participant TB as Trigger BEFORE INSERT
    participant TA as Trigger AFTER INSERT
    participant T as Tables

    CL->>C: POST /commande/validation (rue, code postal, ville)
    C->>C: Vérifie la session et le jeton CSRF
    C->>P: CALL passerCommande(client, rue, cp, ville, panier JSON, @id)
    P->>P: Contrôle panier, client, adresse
    P->>T: START TRANSACTION
    P->>T: INSERT commandes (en_attente)
    loop Chaque article du panier (JSON_TABLE)
        P->>TB: INSERT details_commandes
        TB->>T: SELECT stock, prix, actif ... FOR UPDATE (verrou)
        alt Stock insuffisant ou produit retiré
            TB-->>P: SIGNAL 45000
            P->>T: ROLLBACK (rien n'est enregistré)
            P-->>C: Erreur (RESIGNAL)
            C-->>CL: Message, panier conservé
        else Stock suffisant
            TB->>TB: prix_unitaire = prix du catalogue
            TA->>T: stock = stock - quantité
            TA->>T: montant_total = totalCommande(id)
        end
    end
    P->>T: INSERT livraisons (adresse, en_preparation)
    P->>T: COMMIT
    P-->>C: identifiant de la commande
    C-->>CL: Page de paiement
```

## 3. Payer une commande

Le paiement est **simulé** : `PrestatairePaiementSimule` joue le rôle de Stripe ou PayPal et renvoie un jeton.

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant C as CommandeController (PHP)
    participant PSP as Prestataire simulé
    participant DB as enregistrerPaiement

    CL->>C: POST /commande/{id}/paiement (méthode, titulaire)
    C->>PSP: autoriser(méthode, montant)
    PSP-->>C: jeton et 4 derniers chiffres
    C->>DB: CALL enregistrerPaiement(id, méthode, jeton, 4242, titulaire, client)
    DB->>DB: START TRANSACTION
    DB->>DB: UPDATE commandes SET statut='payee' WHERE client ET statut='en_attente'
    alt Aucune ligne modifiée
        DB-->>C: SIGNAL 45000 « pas en attente de paiement »
    else
        DB->>DB: INSERT paiements (montant = totalCommande)
        DB->>DB: COMMIT
        DB-->>C: OK
    end
    C-->>CL: Détail de la commande
```

## 4. Annuler une commande

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant C as CompteController (PHP)
    participant P as annulerCommande
    participant TAU as Trigger AFTER UPDATE
    participant T as Tables

    CL->>C: POST /mon-compte/commandes/{id}/annuler
    C->>P: CALL annulerCommande(id, client de la session)
    P->>T: UPDATE statut='annulee' WHERE client ET statut en_attente ou payee
    alt Commande expédiée, livrée, déjà annulée ou d'un autre client
        P-->>C: SIGNAL 45000
        C-->>CL: Message d'erreur
    else
        T->>TAU: statut devenu « annulee »
        TAU->>T: Remise en stock
        TAU->>T: Paiement « rembourse »
        C-->>CL: « Commande annulée »
    end
```

## 5. L'administrateur ajoute un produit

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\ProduitController
    participant DB as MySQL (app_admin)

    A->>C: POST /admin/produits (catégorie, nom, prix, stock, image)
    C->>C: Vérifie le rôle admin et le jeton CSRF
    C->>DB: CALL ajouterProduit(..., @id)
    alt Donnée invalide
        DB-->>C: SIGNAL 45000
        C-->>A: Formulaire réaffiché
    else
        DB-->>C: identifiant du produit
        C-->>A: Fiche du produit
    end
```

## 6. Expédier puis confirmer la livraison

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\CommandeController
    participant DB as MySQL (app_admin)

    A->>C: POST /admin/commandes/{id}/expedier (transporteur, suivi)
    C->>DB: CALL expedierCommande(id, transporteur, suivi)
    DB->>DB: Transaction : commande payee → expediee, livraison mise à jour
    DB-->>C: OK ou « Seule une commande payée peut être expédiée »
    A->>C: POST /admin/commandes/{id}/livrer
    C->>DB: CALL confirmerLivraison(id)
    DB->>DB: Transaction : expediee → livree, date de livraison
    DB-->>C: OK
```

## 7. Export CSV et sauvegarde

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\CommandeController
    participant DB as MySQL
    participant CRON as cron
    participant SH as scripts/backup.sh

    A->>C: GET /admin/commandes/export?debut=...&fin=...
    C->>DB: CALL exporterCommandesCSV(debut, fin)
    DB-->>C: Lignes CSV (en-tête + une ligne par article)
    C-->>A: Fichier .csv à télécharger

    CRON->>SH: Chaque jour à 2 h
    SH->>DB: mysqldump (compte ecommerce_backup)
    DB-->>SH: Dump SQL
    SH->>SH: Compresse, vérifie, garde 7 jours
```

## 8. Un visiteur demande à devenir fournisseur

```mermaid
sequenceDiagram
    autonumber
    actor V as Visiteur
    participant C as FournisseurController
    participant DB as MySQL
    actor A as Administrateur
    participant CA as Admin\FournisseurController

    V->>C: POST /devenir-fournisseur (identité, boutique, présentation)
    C->>DB: CALL inscrireFournisseur(..., hash)
    DB->>DB: Transaction : compte « fournisseur » + boutique « en_attente »
    DB-->>C: OK ou erreur (e-mail ou boutique déjà pris)
    C-->>V: Demande envoyée
    A->>CA: POST /admin/fournisseurs/{id}/decision
    CA->>DB: CALL deciderFournisseur(id, approuve)
    DB-->>CA: OK
    CA-->>V: E-mail : boutique approuvée ou refusée
```

## 9. L'administrateur invite un fournisseur

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant CA as Admin\FournisseurController
    participant DB as MySQL
    participant M as Courrier (SMTP)
    actor F as Fournisseur
    participant C as FournisseurController

    A->>CA: POST /admin/fournisseurs (identité, e-mail, boutique)
    CA->>CA: jeton aléatoire, empreinte SHA-256
    CA->>DB: CALL inviterFournisseur(..., empreinte)
    DB-->>CA: compte créé, sans mot de passe utilisable
    CA->>M: lien /invitation?jeton=...
    alt E-mail impossible à envoyer
        CA-->>A: Lien affiché, à transmettre à la main
    else
        M-->>F: E-mail d'invitation
    end
    F->>C: POST /invitation (jeton, mot de passe)
    C->>DB: CALL activerInvitation(empreinte, hash)
    alt Jeton inconnu, expiré ou déjà utilisé
        DB-->>C: SIGNAL 45000
        C-->>F: « Invitation invalide ou expirée »
    else
        DB->>DB: Enregistre le mot de passe, efface le jeton
        C-->>F: Compte activé
    end
```

## 10. Un produit est proposé puis validé

```mermaid
sequenceDiagram
    autonumber
    actor F as Fournisseur
    participant C as FournisseurController
    participant DB as MySQL
    actor A as Administrateur
    participant CA as Admin\ProduitController

    F->>C: POST /fournisseur/produits
    C->>DB: CALL ajouterProduitFournisseur(id, ...)
    DB->>DB: Vérifie la boutique approuvée
    DB->>DB: Transaction : ajouterProduit, puis « en_attente »
    C-->>F: En attente de validation
    A->>CA: POST /admin/produits/{id}/validation
    CA->>DB: CALL validerProduit(id, accepte, motif)
    alt Refus sans motif
        DB-->>CA: SIGNAL 45000
    else Accepté
        DB->>DB: validation = « valide » : visible dans v_catalogue
    else Refusé
        DB->>DB: validation = « refuse », motif enregistré
    end
```

## 11. Modifier ses paramètres

```mermaid
sequenceDiagram
    autonumber
    actor U as Utilisateur
    participant C as CompteController
    participant DB as MySQL (app_client)

    U->>C: POST /mon-compte/parametres/profil ou mot-de-passe
    C->>DB: CALL obtenirUtilisateurParEmail(e-mail de la session)
    C->>C: password_verify(mot de passe actuel)
    alt Mot de passe actuel faux
        C-->>U: Message d'erreur
    else
        C->>DB: CALL modifierProfil(...) ou modifierMotDePasse(id, hash)
        C->>C: Nouvel identifiant de session
        C-->>U: Enregistré
    end
```

