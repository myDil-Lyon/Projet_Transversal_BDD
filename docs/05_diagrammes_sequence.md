# Diagrammes de séquence

Les échanges suivent l'architecture du projet :

```
Navigateur (HTML/JS) → public/index.php (Router) → Contrôleur → Modèle → Database (PDO)
                                                                   → MySQL (procédures, triggers)
```

- PHP se connecte avec le compte **app_client** ou **app_admin**, selon la zone du site.
- Tous les appels utilisent des **requêtes préparées** : `CALL procedure(?, ?, ...)`.

## 1. Inscription puis connexion

```mermaid
sequenceDiagram
    autonumber
    actor V as Visiteur
    participant N as Navigateur
    participant C as AuthController (PHP)
    participant DB as MySQL (app_client)

    V->>N: Remplit le formulaire d'inscription
    N->>C: POST /inscription (nom, prénom, email, mot de passe, jeton CSRF)
    C->>C: Vérifie le jeton CSRF et la robustesse du mot de passe
    C->>C: hash = password_hash(mot de passe)
    C->>DB: CALL inscrireUtilisateur(nom, prénom, email, hash, @id)
    alt E-mail déjà utilisé ou invalide
        DB-->>C: SIGNAL 45000 « Cette adresse e-mail est déjà utilisée »
        C-->>N: Formulaire réaffiché avec le message d'erreur
    else Compte créé
        DB-->>C: id_utilisateur
        C-->>N: Redirection vers /connexion
    end

    V->>N: Saisit e-mail et mot de passe
    N->>C: POST /connexion
    C->>DB: CALL obtenirUtilisateurParEmail(email)
    DB-->>C: id, nom, hash, rôle, minutes de blocage (ou aucune ligne)
    alt Compte bloqué (5 échecs d'affilée, RG23)
        C-->>N: « Trop de tentatives échouées. Réessayez dans N minutes. »
    else Mot de passe correct (password_verify)
        C->>DB: CALL reinitialiserEchecsConnexion(id)
        C->>C: session_regenerate_id() puis stocke id et rôle en session
        C-->>N: Redirection vers l'accueil (ou /admin si rôle admin)
    else Identifiants invalides
        C->>DB: CALL enregistrerEchecConnexion(email)
        C-->>N: « E-mail ou mot de passe incorrect » (message volontairement générique)
    end
```

## 2. Passer une commande (scénario principal)

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant N as Navigateur
    participant C as CommandeController (PHP)
    participant P as Procédure passerCommande
    participant TB as Trigger BEFORE INSERT<br>(details_commandes)
    participant TA as Trigger AFTER INSERT<br>(details_commandes)
    participant T as Tables

    CL->>N: Valide son panier et choisit une adresse
    N->>C: POST /commande (panier JSON, id_adresse, jeton CSRF)
    C->>C: Vérifie la session (client connecté) et le jeton CSRF
    C->>P: CALL passerCommande(id_session, id_adresse, panier, @id)
    P->>T: Vérifie panier non vide, client actif, adresse dans son carnet
    P->>T: START TRANSACTION
    P->>T: INSERT commandes (statut en_attente)

    loop Pour chaque article du panier (JSON_TABLE)
        P->>TB: INSERT details_commandes
        TB->>T: SELECT stock, actif FROM produits ... FOR UPDATE (verrou)
        alt Stock insuffisant ou produit inactif
            TB-->>P: SIGNAL 45000 « Stock insuffisant pour le produit n° x »
            P->>T: ROLLBACK (commande, lignes et stocks annulés)
            P-->>C: Erreur renvoyée (RESIGNAL)
            C-->>N: Message d'erreur, panier conservé
        else Stock suffisant
            TB-->>TA: Ligne insérée (quantité seule, le prix reste dans PRODUIT)
            TA->>T: UPDATE produits SET stock = stock - quantité
            Note over T: trg_produits_after_update :<br>INSERT historique_produits (stock, « Commande n° id »)
            TA->>T: UPDATE commandes SET montant_total = totalCommande(id)<br>(quantités × prixALaDate)
        end
    end

    P->>T: INSERT livraisons (en_preparation)
    P->>T: COMMIT
    P-->>C: @id = id_commande
    C-->>N: Redirection vers la page de paiement
```

## 3. Payer une commande

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant N as Navigateur
    participant PSP as Prestataire de paiement<br>(Stripe / PayPal)
    participant C as PaiementController (PHP)
    participant DB as MySQL

    CL->>N: Saisit sa carte (formulaire du prestataire)
    N->>PSP: Données de carte (elles ne passent jamais par notre serveur)
    PSP-->>N: jeton + 4 derniers chiffres
    N->>C: POST /paiement (id_commande, jeton, 4 derniers chiffres)
    C->>DB: CALL enregistrerPaiement(id, 'carte', jeton, '4242', titulaire)
    DB->>DB: Vérifie que la commande est en_attente et que les 4 chiffres sont valides
    DB->>DB: START TRANSACTION
    DB->>DB: INSERT paiements (montant = totalCommande(id), statut accepte)
    DB->>DB: UPDATE commandes SET statut = 'payee'
    Note over DB: trg_commandes_before_update :<br>transition en_attente → payee autorisée
    DB->>DB: COMMIT
    DB-->>C: OK
    C-->>N: Page de confirmation de commande
```

## 4. Annuler une commande

```mermaid
sequenceDiagram
    autonumber
    actor CL as Client
    participant C as CommandeController (PHP)
    participant P as Procédure annulerCommande
    participant TBU as Trigger BEFORE UPDATE<br>(commandes)
    participant TAU as Trigger AFTER UPDATE<br>(commandes)
    participant T as Tables

    CL->>C: POST /commande/{id}/annuler
    C->>P: CALL annulerCommande(id, id_session)
    P->>TBU: UPDATE commandes SET statut = 'annulee'<br>WHERE id = ? AND id_utilisateur = ?
    alt Commande déjà expédiée, livrée ou annulée
        TBU-->>P: SIGNAL 45000 « Une commande expédiée ne peut plus être annulée »
        P-->>C: Erreur
        C-->>CL: Message d'erreur
    else Commande d'un autre client
        P-->>C: SIGNAL 45000 « Commande introuvable » (0 ligne modifiée)
        C-->>CL: Message d'erreur
    else Annulation autorisée
        TBU-->>TAU: Statut mis à jour
        TAU->>T: UPDATE produits + quantités (remise en stock)
        Note over T: historique_produits : « Annulation commande n° id »
        TAU->>T: UPDATE paiements SET statut = 'rembourse'
        P-->>C: OK
        C-->>CL: « Commande annulée, remboursement en cours »
    end
```

## 5. L'administrateur ajoute un produit

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\ProduitController (PHP)
    participant DB as MySQL (app_admin)

    A->>C: POST /admin/produits (catégorie, nom, prix, stock, image)
    C->>C: Vérifie la session (rôle admin) et le jeton CSRF
    C->>C: Contrôle et enregistre l'image (type MIME, taille)
    C->>DB: CALL ajouterProduit(id_cat, nom, description, prix, stock, image, @id)
    alt Données invalides
        DB-->>C: SIGNAL 45000 « Le prix doit être positif » / « Catégorie inexistante »
        C-->>A: Formulaire réaffiché avec l'erreur
    else Produit créé
        DB-->>C: id_produit
        C-->>A: Redirection vers la liste des produits
    end
```

## 6. Tâches d'exploitation : export CSV et sauvegarde quotidienne

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\ExportController (PHP)
    participant DB as MySQL
    participant CRON as cron (serveur)
    participant SH as scripts/backup.sh
    participant FS as Disque (backups/)

    rect rgb(238, 244, 251)
    Note over A,DB: Export CSV des commandes (étape 9)
    A->>C: GET /admin/export?debut=2026-12-01&fin=2026-12-31
    C->>DB: CALL rapportDetailsCommandes(debut, fin)
    DB-->>C: Lignes (commande, client, produit, quantité, prix…)
    C-->>A: Fichier commandes.csv (Content-Disposition: attachment)
    end

    rect rgb(255, 247, 230)
    Note over CRON,FS: Sauvegarde quotidienne à 2 h (étape 10)
    CRON->>SH: Exécution planifiée (0 2 * * *)
    SH->>DB: mysqldump --single-transaction --routines --triggers (compte ecommerce_backup)
    DB-->>SH: Dump SQL
    SH->>FS: ecommerce_AAAA-MM-JJ_HHMMSS.sql.gz
    SH->>SH: Vérifie l'intégrité (gzip -t + « Dump completed »)
    SH->>FS: Supprime les sauvegardes de plus de 7 jours
    end
```

## 7. L'administrateur expédie puis confirme la livraison

```mermaid
sequenceDiagram
    autonumber
    actor A as Administrateur
    participant C as Admin\CommandeController (PHP)
    participant P as Procédures expedierCommande<br>et confirmerLivraison
    participant TBU as Trigger BEFORE UPDATE<br>(commandes)
    participant T as Tables

    A->>C: POST /admin/commandes/{id}/expedier (transporteur, n° de suivi)
    C->>P: CALL expedierCommande(id, transporteur, numero_suivi)
    P->>P: START TRANSACTION
    P->>TBU: UPDATE commandes SET statut = 'expediee'
    alt Commande non payée, annulée ou déjà expédiée
        TBU-->>P: SIGNAL 45000 « Transition de statut interdite »
        P->>P: ROLLBACK
        P-->>C: Erreur
        C-->>A: Message d'erreur
    else Commande payée
        TBU-->>P: Transition payee → expediee autorisée
        P->>T: UPDATE livraisons SET statut = 'expediee', transporteur, numero_suivi
        P->>P: COMMIT
        P-->>C: OK
        C-->>A: Commande et livraison « expédiées »
    end

    A->>C: POST /admin/commandes/{id}/livree
    C->>P: CALL confirmerLivraison(id)
    P->>TBU: UPDATE commandes SET statut = 'livree'
    TBU-->>P: Transition expediee → livree autorisée
    P->>T: UPDATE livraisons SET statut = 'livree', date_livraison = NOW()
    P->>P: COMMIT
    P-->>C: OK
    C-->>A: Commande livrée
```
