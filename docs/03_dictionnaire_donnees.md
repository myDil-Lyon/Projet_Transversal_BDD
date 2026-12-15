# Dictionnaire de données

**Base :** `ecommerce`. **SGBD :** MySQL 8.4. **Moteur :** InnoDB. **Encodage :** utf8mb4 (`utf8mb4_0900_ai_ci`).

**Légende :** **PK** clé primaire, **FK** clé étrangère, **UK** unique, **NN** NOT NULL, **AI** AUTO_INCREMENT, **DEF** valeur par défaut, **CK** contrainte CHECK.

## 1. Les 12 tables (8 métier, puis 4 techniques en fin de section)

### `utilisateurs`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, AI | Identifiant |
| nom | VARCHAR(100) | NN | Nom de famille |
| prenom | VARCHAR(100) | NN | Prénom |
| email | VARCHAR(255) | NN, UK | Identifiant de connexion, en minuscules |
| mot_de_passe_hash | VARCHAR(255) | NN | Empreinte bcrypt (`password_hash` en PHP), jamais le mot de passe |
| role | ENUM('admin','client','fournisseur') | NN, DEF 'client' | Rôle applicatif |
| actif | BOOLEAN | NN, DEF TRUE | FALSE : le compte ne peut plus se connecter ni commander |
| date_creation | DATETIME | NN, DEF maintenant | Date d'inscription |

### `fournisseurs`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, FK (CASCADE) | Compte du fournisseur (une boutique par compte) |
| nom_boutique | VARCHAR(150) | NN, UK | Nom affiché sur les produits |
| justification | VARCHAR(1000) | | Saisie à l'inscription en ligne |
| statut | ENUM('en_attente','approuve','refuse') | NN, DEF 'en_attente' | Décision de l'administrateur |
| date_demande | DATETIME | NN, DEF maintenant | Date de la demande |
| jeton_invitation | CHAR(64) | UK | **Empreinte SHA-256** du lien d'invitation |
| invitation_expire | DATETIME | | Fin de validité du lien (7 jours) |

### `categories`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_categorie | INT UNSIGNED | PK, AI | Identifiant |
| nom | VARCHAR(100) | NN, UK | Nom affiché |
| description | VARCHAR(500) | | Texte de présentation |

### `produits`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_produit | INT UNSIGNED | PK, AI | Identifiant. La photo `public/img/produits/{id}.jpg` ou `.webp` lui correspond |
| id_categorie | INT UNSIGNED | NN, FK (RESTRICT) | Catégorie |
| nom | VARCHAR(150) | NN | Nom commercial |
| description | TEXT | | Description |
| prix | DECIMAL(10,2) | NN, CK ≥ 0 | Tarif actuel en euros |
| stock | INT | NN, DEF 0, CK ≥ 0 | Quantité disponible |
| image_url | VARCHAR(255) | | Chemin d'image imposé (facultatif) |
| actif | BOOLEAN | NN, DEF TRUE | FALSE : retiré de la vente |
| id_fournisseur | INT UNSIGNED | FK (RESTRICT) | Boutique qui propose le produit ; vide : produit de Comptoir |
| validation | ENUM('en_attente','valide','refuse') | NN, DEF 'valide' | Seul un produit `valide` est en vente |
| motif_refus | VARCHAR(255) | | Raison donnée par l'administrateur |

### `commandes`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_commande | INT UNSIGNED | PK, AI | Numéro de commande |
| id_utilisateur | INT UNSIGNED | NN, FK (RESTRICT) | Client |
| date_commande | DATETIME | NN, DEF maintenant | Date de la commande |
| statut | ENUM('en_attente','payee','expediee','livree','annulee') | NN, DEF 'en_attente' | État (cycle de vie) |
| montant_total | DECIMAL(10,2) | NN, DEF 0 | **Calculé par trigger**, jamais saisi |

### `details_commandes`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_commande | INT UNSIGNED | PK, FK (CASCADE) | Commande |
| id_produit | INT UNSIGNED | PK, FK (RESTRICT) | Produit |
| quantite | INT | NN, CK > 0 | Quantité commandée |
| prix_unitaire | DECIMAL(10,2) | NN, DEF 0 | **Prix payé**, recopié du catalogue par le trigger |

### `paiements` (données sensibles)

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_paiement | INT UNSIGNED | PK, AI | Identifiant |
| id_commande | INT UNSIGNED | NN, UK, FK (RESTRICT) | Commande réglée (une seule fois) |
| montant | DECIMAL(10,2) | NN | Somme encaissée |
| methode | ENUM('carte','paypal','virement') | NN | Moyen de paiement |
| statut | ENUM('accepte','rembourse') | NN, DEF 'accepte' | État du paiement |
| jeton_paiement | VARCHAR(255) | NN | Référence fournie par le prestataire |
| carte_4_derniers | CHAR(4) | | 4 derniers chiffres seulement |
| titulaire | VARCHAR(150) | NN | Nom du payeur |
| date_paiement | DATETIME | NN, DEF maintenant | Date |

### `livraisons`

| Colonne | Type | Contraintes | Description |
|---|---|---|---|
| id_livraison | INT UNSIGNED | PK, AI | Identifiant |
| id_commande | INT UNSIGNED | NN, UK, FK (CASCADE) | Commande suivie |
| rue | VARCHAR(255) | NN | Adresse saisie à la commande |
| code_postal | VARCHAR(10) | NN | En texte, pour garder le zéro initial |
| ville | VARCHAR(100) | NN | Ville |
| transporteur | VARCHAR(100) | | Renseigné à l'expédition |
| numero_suivi | VARCHAR(100) | | Renseigné à l'expédition |
| statut | ENUM('en_preparation','expediee','livree') | NN, DEF 'en_preparation' | État de la livraison |
| date_expedition | DATETIME | | |
| date_livraison | DATETIME | | |

## 2. Les 8 vues

| Vue | Contenu | Qui la lit |
|---|---|---|
| `v_catalogue` | Produits en vente et validés, avec leur catégorie et leur boutique | client |
| `v_categories` | Catégories avec leur nombre de produits en vente | client, admin, fournisseur |
| `v_commandes` | Commandes avec nom du client, adresse et suivi (livraison « annulee » si la commande l'est) | admin (et `mesCommandes`, `exporterCommandesCSV`) |
| `v_details_commandes` | Lignes avec nom du produit, prix payé et sous-total | admin (et `detailCommande`, export) |
| `v_paiements_securises` | Paiements **masqués** : ni jeton, ni titulaire, carte réduite à `**** **** **** 4242` | admin |
| `v_fournisseurs` | Boutiques avec leur contact, leur statut et les pièces manquantes, sans mot de passe ni jeton | admin |
| `v_justificatifs` | Pièces des fournisseurs (type, nom, taille, empreinte), **sans le contenu** | admin |
| `v_journal_audit` | Journal d'audit en lecture seule | admin |

## 3. Fonction, procédures et curseurs

| Nom | Rôle | Appelé par |
|---|---|---|
| `totalCommande(id)` (fonction) | Somme des quantités × prix payés | trigger, paiement |
| `ajouterProduit` | Contrôle puis ajoute un produit | admin |
| `passerCommande` | Crée commande, lignes et livraison dans une transaction | client |
| `enregistrerPaiement` | Passe la commande à `payee` et enregistre le paiement | client |
| `annulerCommande` | Annule une commande non expédiée du client | client |
| `mesCommandes` | Commandes du client connecté | client |
| `detailCommande` | Lignes d'une commande **de ce client** | client |
| `expedierCommande` | Commande et livraison passent à « expédiée » | admin |
| `confirmerLivraison` | Commande et livraison passent à « livrée » | admin |
| `inscrireUtilisateur` | Crée un compte client | client |
| `obtenirUtilisateurParEmail` | Renvoie le compte et l'empreinte du mot de passe | client |
| `inscrireFournisseur` | Crée un compte et une demande de boutique | client |
| `activerInvitation` | L'invité choisit son mot de passe, une seule fois | client |
| `modifierProfil`, `modifierMotDePasse` | Paramètres du compte | client |
| `creerCompteFournisseur` | Partie commune à l'inscription et à l'invitation | autres procédures |
| `inviterFournisseur`, `renouvelerInvitation` | Crée un compte approuvé et son invitation | admin |
| `deciderFournisseur` | Approuve ou refuse une demande | admin |
| `validerProduit` | Accepte un produit, ou le refuse avec un motif | admin |
| `maBoutique`, `renommerBoutique` | Lit ou renomme sa boutique | fournisseur |
| `produitsFournisseur` | Liste ses produits | fournisseur |
| `ajouterProduitFournisseur`, `modifierProduitFournisseur` | Propose ou modifie un de ses produits | fournisseur |
| `exporterCommandesCSV` | Produit le CSV des commandes d'une période | admin |
| `afficherProduitsCategorie` (**curseur**) | Prépare l'affichage des produits d'une catégorie | client |
| `alerteStockFaible` (**curseur**, bonus) | Liste les produits à réapprovisionner | admin |

Le détail de chaque routine (paramètres, erreurs, droits) est dans [Dictionnaire_fonctions.docx](Dictionnaire_fonctions.docx).

## 4. Les 7 triggers

| Trigger | Moment | Rôle |
|---|---|---|
| `trg_details_before_insert` | avant l'ajout d'une ligne | Vérifie que le produit est en vente, validé, et que le stock suffit (ligne verrouillée), puis recopie le prix |
| `trg_details_after_insert` | après l'ajout d'une ligne | **Met à jour le stock** et le montant de la commande |
| `trg_commandes_after_update` | après une modification de commande | Si elle est annulée : remet le stock et marque le paiement remboursé |
| `trg_produits_audit` | après modification d'un produit | Journalise prix, activation et validation |
| `trg_fournisseurs_audit` | après modification d'un fournisseur | Journalise la décision (approuvé, refusé) |
| `trg_commandes_audit` | après modification de commande | Journalise le changement de statut |
| `trg_utilisateurs_audit` | après modification d'un compte | Journalise rôle, activation et changement de mot de passe (jamais sa valeur) |

## 5. Rôles et droits

| Rôle MySQL | Compte | Peut | Ne peut pas |
|---|---|---|---|
| `role_client` | `app_client` | Lire `v_catalogue` et `v_categories` ; exécuter 12 procédures | Lire ou modifier **une seule table** |
| `role_admin` | `app_admin` | Lire, ajouter, modifier les produits ; lire les catégories et les vues ; exécuter 9 procédures | Supprimer un produit (`REVOKE`), lire les comptes et les paiements bruts, modifier une commande à la main |
| `role_fournisseur` | `app_fournisseur` | Lire `v_categories` ; exécuter 5 procédures sur sa boutique | Lire une table, voir les produits des autres, valider un produit |
| `role_backup` | `ecommerce_backup` | Lire la base pour `mysqldump` | Écrire |
| `role_notifications` | `app_notifications` | Exécuter `relancerDossiersIncomplets`, `notificationsAEnvoyer`, `marquerNotification` | Tout le reste ; n'est jamais utilisé par le site web |

Le rôle fournisseur exécute en plus `deposerJustificatif` et `mesJustificatifs` ; l'administrateur lit `v_justificatifs` et `v_journal_audit` et exécute `lireJustificatif` ; le rôle client exécute `enregistrerEchecConnexion` et `reinitialiserEchecsConnexion`.

## 6. Les 4 tables techniques

| Table | Colonnes principales | Rôle |
|---|---|---|
| `justificatifs` | id_fournisseur, type (`kbis`, `identite`), nom_fichier, type_mime, taille (1 à 2 097 152), empreinte SHA-256, contenu (`MEDIUMBLOB`), date_depot ; unique (fournisseur, type) | Pièces des fournisseurs |
| `notifications` | id_utilisateur, type, sujet, corps, statut, tentatives, date_envoi | File d'attente des e-mails de relance |
| `journal_audit` | date_evenement, compte (`USER()`), action, cible, id_cible, details | Trace des actions sensibles |
| `tentatives_connexion` | email (clé), nb_echecs, dernier_echec, bloque_jusqu | Blocage après 5 échecs |

À cela s'ajoutent la colonne `fournisseurs.derniere_relance` et les index `idx_commandes_statut`, `idx_produits_vente` et `idx_fournisseurs_statut`. Les routines correspondantes sont décrites dans [12_securite_procedures_et_sauvegarde.md](12_securite_procedures_et_sauvegarde.md).
