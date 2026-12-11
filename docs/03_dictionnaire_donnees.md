# Dictionnaire de données

**Base :** `ecommerce`. **SGBD :** MySQL 8.4. **Moteur :** InnoDB. **Encodage :** utf8mb4 (`utf8mb4_0900_ai_ci`).

**Légende des contraintes**
- **PK** : clé primaire
- **FK** : clé étrangère
- **UK** : unique
- **NN** : NOT NULL
- **AI** : AUTO_INCREMENT
- **DEF** : valeur par défaut
- **CK** : CHECK

## 1. `utilisateurs`
Comptes de la boutique : administrateurs et clients.

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, AI | Identifiant de l'utilisateur | 2 |
| nom | VARCHAR(100) | NN | Nom de famille | Martin |
| prenom | VARCHAR(100) | NN | Prénom | Alice |
| email | VARCHAR(255) | NN, UK | Identifiant de connexion, stocké en minuscules | alice.martin@mail.test |
| mot_de_passe_hash | VARCHAR(255) | NN | Empreinte bcrypt du mot de passe (`password_hash` en PHP). Jamais en clair. | $2y$12$R3BL… |
| telephone | VARCHAR(20) | — | Numéro de téléphone | 0601020304 |
| role | ENUM('admin','client') | NN, DEF 'client' | Rôle applicatif | client |
| actif | BOOLEAN | NN, DEF TRUE | FALSE = compte désactivé (RG4) | 1 |
| date_creation | DATETIME | NN, DEF CURRENT_TIMESTAMP | Date d'inscription | 2026-12-08 10:44:42 |
| tentatives_echec | TINYINT UNSIGNED | NN, DEF 0 | Connexions ratées d'affilée (RG23) | 0 |
| verrouille_jusqua | DATETIME | NULL | Le compte est bloqué jusqu'à cette date (RG23) ; NULL = non bloqué | NULL |

## 2. `adresses`
Adresses postales. Une adresse est enregistrée **une seule fois** et peut être partagée par plusieurs clients (RG3).

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_adresse | INT UNSIGNED | PK, AI | Identifiant de l'adresse | 1 |
| rue | VARCHAR(255) | NN | Numéro et voie | 12 rue de la République |
| code_postal | VARCHAR(10) | NN | Code postal. En texte, pour garder le zéro initial (01000). | 69002 |
| ville | VARCHAR(100) | NN | Ville | Lyon |
| pays | VARCHAR(100) | NN, DEF 'France' | Pays | France |

Contrainte : `UK (rue, code_postal, ville, pays)`. Deux clients qui saisissent la même adresse partagent la même ligne.

## 3. `utilisateurs_adresses`
Carnet d'adresses : association n-n POSSÉDER du MCD. Un client a 0 à n adresses ; une adresse a 0 à n clients.

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, FK → utilisateurs (CASCADE) | Client | 4 |
| id_adresse | INT UNSIGNED | PK, FK → adresses (RESTRICT) | Adresse | 1 |
| libelle | VARCHAR(50) | NN, DEF 'Domicile' | Nom donné par **ce** client à l'adresse | Domicile |
| par_defaut | BOOLEAN | NN, DEF FALSE | Adresse proposée par défaut à ce client. La première adresse saisie l'est automatiquement. | 1 |
| date_ajout | DATETIME | NN, DEF CURRENT_TIMESTAMP | Date d'ajout au carnet | 2026-12-08 10:44:42 |

Clé primaire composée `(id_utilisateur, id_adresse)` : un client ne peut pas avoir deux fois la même adresse.

## 4. `categories`

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_categorie | INT UNSIGNED | PK, AI | Identifiant de la catégorie | 2 |
| nom | VARCHAR(100) | NN, UK | Nom affiché | Informatique |
| description | VARCHAR(500) | — | Texte de présentation | Ordinateurs portables… |

## 5. `produits`

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_produit | INT UNSIGNED | PK, AI | Identifiant du produit | 11 |
| id_categorie | INT UNSIGNED | NN, FK → categories (RESTRICT) | Catégorie du produit | 2 |
| nom | VARCHAR(150) | NN | Nom commercial | PC portable Studio 15 |
| description | TEXT | — | Description détaillée | Intel Core i5, 16 Go RAM… |
| prix | DECIMAL(10,2) | NN, CK ≥ 0 | Prix TTC actuel en euros. **Seul endroit où le prix est stocké** : le prix d'une commande passée se retrouve avec `prixALaDate()` (RG10). | 749.00 |
| stock | INT | NN, DEF 0, CK ≥ 0 | Quantité disponible | 20 |
| image_url | VARCHAR(255) | — | Chemin de l'image | /img/produits/11.jpg |
| actif | BOOLEAN | NN, DEF TRUE | FALSE = retiré de la vente (RG7) | 1 |
| date_ajout | DATETIME | NN, DEF CURRENT_TIMESTAMP | Date de mise en catalogue | 2026-12-08 10:44:42 |

Index : `idx_produits_categorie (id_categorie, actif)`, pour l'affichage du catalogue.

## 6. `commandes`

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_commande | INT UNSIGNED | PK, AI | Numéro de commande | 1 |
| id_utilisateur | INT UNSIGNED | NN, FK → utilisateurs (RESTRICT) | Client | 2 |
| id_adresse_livraison | INT UNSIGNED | NN, FK → adresses (RESTRICT) | Adresse de livraison. Elle doit figurer dans le carnet du client (RG11). | 1 |
| date_commande | DATETIME(6) | NN, DEF CURRENT_TIMESTAMP(6) | Date et heure de la commande, à la microseconde : sert à retrouver le prix du jour | 2026-12-08 10:44:42.123456 |
| statut | ENUM('en_attente','payee','expediee','livree','annulee') | NN, DEF 'en_attente' | État de la commande (RG14) | payee |
| montant_total | DECIMAL(10,2) | NN, DEF 0 | Total TTC, figé au moment de la commande. **Calculé par trigger**, ne pas saisir. | 628.80 |

Index : `idx_commandes_date (date_commande)` et `idx_commandes_statut (statut)`.

## 7. `details_commandes`
Lignes de commande. Correspond à l'association CONTENIR du MCD.

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_commande | INT UNSIGNED | PK, FK → commandes (CASCADE) | Commande concernée | 1 |
| id_produit | INT UNSIGNED | PK, FK → produits (RESTRICT) | Produit commandé | 5 |
| quantite | INT | NN, CK > 0 | Quantité commandée | 2 |

Clé primaire composée `(id_commande, id_produit)` : un produit apparaît une seule fois par commande. **Pas de colonne prix** : le prix est un attribut du produit (RG10).

## 8. `paiements`
Données sensibles. Pas d'accès direct : la lecture passe par la vue `v_paiements_securises`.

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_paiement | INT UNSIGNED | PK, AI | Identifiant du paiement | 1 |
| id_commande | INT UNSIGNED | NN, UK, FK → commandes (RESTRICT) | Commande réglée. Un seul paiement par commande. | 1 |
| montant | DECIMAL(10,2) | NN | Montant encaissé, égal à `totalCommande()` | 628.80 |
| methode | ENUM('carte','paypal','virement') | NN | Moyen de paiement | carte |
| statut | ENUM('en_attente','accepte','refuse','rembourse') | NN, DEF 'en_attente' | État du paiement (RG17) | accepte |
| jeton_paiement | VARCHAR(255) | — | Référence fournie par le prestataire (Stripe, PayPal) | tok_demo_0001 |
| carte_4_derniers | CHAR(4) | — | 4 derniers chiffres de la carte. Les seules données de carte conservées (RG16). | 4242 |
| titulaire | VARCHAR(150) | — | Nom du titulaire | Alice Martin |
| date_paiement | DATETIME | NN, DEF CURRENT_TIMESTAMP | Date du paiement | 2026-12-08 10:44:42 |

## 9. `livraisons`

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_livraison | INT UNSIGNED | PK, AI | Identifiant de la livraison | 2 |
| id_commande | INT UNSIGNED | NN, UK, FK → commandes (CASCADE) | Commande livrée | 2 |
| transporteur | VARCHAR(100) | — | Nom du transporteur | Colissimo |
| numero_suivi | VARCHAR(100) | — | Numéro de suivi du colis | 6A12345678901 |
| statut | ENUM('en_preparation','expediee','en_transit','livree') | NN, DEF 'en_preparation' | État de la livraison | expediee |
| date_expedition | DATETIME | — | Date d'envoi | 2026-12-08 10:44:42 |
| date_livraison | DATETIME | — | Date de réception | NULL |

## 10. `historique_produits`
Historique unique des changements de stock et de prix. Alimentée **uniquement par trigger** (RG19).

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_historique | INT UNSIGNED | PK, AI | Identifiant de la modification | 6 |
| id_produit | INT UNSIGNED | NN, FK → produits (CASCADE) | Produit concerné | 11 |
| type_modification | ENUM('stock','prix') | NN | Ce qui a changé | prix |
| ancienne_valeur | DECIMAL(10,2) | NN | Valeur avant la modification (stock ou prix) | 10.00 |
| nouvelle_valeur | DECIMAL(10,2) | NN | Valeur après la modification | 12.50 |
| motif | VARCHAR(255) | NN | Origine : « Commande #3 », « Annulation commande #3 », « Ajustement manuel », « Changement de prix » | Commande #3 |
| date_modification | DATETIME(6) | NN, DEF CURRENT_TIMESTAMP(6) | Date de la modification, à la microseconde | 2026-12-08 10:45:13.000000 |

Index : `idx_historique_produit (id_produit, type_modification, date_modification)`, utilisé par `prixALaDate()`.

## 10 bis. `avis`

Table issue de l'association n-n NOTER entre UTILISATEUR et PRODUIT (RG22).

| Colonne | Type | Contraintes | Description | Exemple |
|---|---|---|---|---|
| id_utilisateur | INT UNSIGNED | PK, FK → utilisateurs (CASCADE) | Auteur de l'avis | 2 |
| id_produit | INT UNSIGNED | PK, FK → produits (CASCADE) | Produit noté | 3 |
| note | TINYINT UNSIGNED | NN, CK entre 1 et 5 | Note donnée au produit | 5 |
| commentaire | VARCHAR(1000) | — | Commentaire facultatif | Très bonne tablette… |
| date_avis | DATETIME | NN, DEF CURRENT_TIMESTAMP | Date de l'avis ou de sa dernière modification | 2026-12-08 17:17:51 |

La clé composée garantit un seul avis par client et par produit. Le trigger `trg_avis_before_insert` n'accepte un avis que si le client a reçu le produit. Index : `idx_avis_produit (id_produit, date_avis)`, pour afficher les avis d'un produit.

---

## 11. Vues

| Vue | Contenu | Données masquées | Accès |
|---|---|---|---|
| v_catalogue | Produits actifs avec le nom de leur catégorie, leur note moyenne (`note_moyenne`) et leur nombre d'avis (`nb_avis`) | Produits désactivés | client, admin |
| v_categories | Catégories avec leur nombre de produits actifs | — | client, admin |
| v_utilisateurs | Comptes utilisateurs | `mot_de_passe_hash` | admin |
| v_paiements_securises | Paiements, carte affichée `**** **** **** 4242` | `jeton_paiement`, `titulaire` | admin |
| v_commandes | Commandes avec client, livraison et adresse | — | admin (le client passe par `mesCommandes`) |
| v_details_commandes | Lignes de commande avec le nom du produit, le prix payé (calculé par `prixALaDate`) et le sous-total | — | admin |

## 12. Fonctions

| Fonction | Paramètres | Retour | Rôle |
|---|---|---|---|
| prixALaDate | id_produit, date | DECIMAL(10,2) | Prix du produit à une date, reconstitué depuis `historique_produits` |
| totalCommande | id_commande | DECIMAL(10,2) | Somme de `quantite × prixALaDate(produit, date de la commande)` |
| stockDisponible | id_produit | INT | Stock du produit, ou -1 si le produit n'existe pas |
| nbCommandesClient | id_utilisateur | INT | Nombre de commandes non annulées du client |
| noteMoyenne | id_produit | DECIMAL(2,1) | Moyenne des avis du produit, arrondie à une décimale ; NULL sans avis |

## 13. Procédures stockées

| Procédure | Paramètres d'entrée | Sortie | Rôle | Accès |
|---|---|---|---|---|
| ajouterProduit | catégorie, nom, description, prix, stock, image | id_produit | Contrôle les valeurs, puis crée le produit | admin |
| rechercherProduits | terme | jeu de résultats | Recherche dans le nom, la description et la catégorie des produits actifs | client, admin |
| passerCommande | id_utilisateur, id_adresse, articles (JSON) | id_commande | Crée la commande en transaction (tout ou rien) | client |
| enregistrerPaiement | id_commande, méthode, jeton, 4 derniers chiffres, titulaire | — | Enregistre le paiement et passe la commande à `payee` | client |
| annulerCommande | id_commande, id_utilisateur (NULL = admin) | — | Annule la commande. La remise en stock est faite par trigger. NULL est refusé pour un client. | client, admin |
| expedierCommande | id_commande, transporteur, numéro de suivi | — | Passe la commande **et** sa livraison à `expediee`, en transaction (RG20) | admin |
| confirmerLivraison | id_commande | — | Passe la commande **et** sa livraison à `livree`, en transaction (RG20) | admin |
| inscrireUtilisateur | nom, prénom, email, hash | id_utilisateur | Crée un compte client | client |
| obtenirUtilisateurParEmail | email | jeu de résultats | Données nécessaires à la connexion, avec les minutes de blocage restantes | client |
| enregistrerEchecConnexion | email | — | Compte un échec ; au 5e d'affilée, bloque le compte 15 minutes (RG23). Silencieuse si l'e-mail est inconnu. | client |
| reinitialiserEchecsConnexion | id_utilisateur | — | Remet le compteur d'échecs à zéro après une connexion réussie | client |
| monProfil | id_utilisateur | jeu de résultats | Profil du client connecté (sans le hash du mot de passe) | client |
| modifierProfil | id_utilisateur, nom, prénom, téléphone | — | Met à jour le profil ; nom et prénom obligatoires, téléphone contrôlé | client |
| changerMotDePasse | id_utilisateur, nouveau hash | — | Remplace le hash ; refuse un mot de passe qui n'est pas haché. L'ancien mot de passe est vérifié en PHP. | client |
| ajouterAdresse | id_utilisateur, libellé, rue, CP, ville, pays | id_adresse | Ajoute l'adresse au carnet du client ; réutilise l'adresse si elle existe déjà | client |
| retirerAdresse | id_utilisateur, id_adresse | — | Retire l'adresse du carnet ; l'adresse reste en base | client |
| definirAdresseParDefaut | id_utilisateur, id_adresse | — | Rend cette adresse par défaut et retire ce statut aux autres adresses du client, en transaction | client |
| mesAdresses | id_utilisateur | jeu de résultats | Carnet d'adresses du client | client |
| mesCommandes | id_utilisateur | jeu de résultats | Historique des commandes du client | client |
| detailCommande | id_commande, id_utilisateur | jeu de résultats | Lignes d'une commande, si elle appartient au client (NULL réservé à l'admin) | client, admin |
| exporterCommandesCSV | date de début, date de fin | nom du fichier | Export CSV côté serveur (`INTO OUTFILE`) | admin |
| rapportDetailsCommandes | date de début, date de fin | jeu de résultats | Données de l'export ; le CSV est généré par PHP | admin |
| reapprovisionnerProduit | id_produit, quantité, motif | — | Ajoute du stock ; le motif est écrit dans `historique_produits` | admin |
| modifierPrix | id_produit, nouveau prix | — | Change le prix ; l'ancien est conservé dans l'historique | admin |
| tableauDeBord | — | jeu de résultats | Chiffre d'affaires du jour et du mois, commandes à traiter, ruptures, clients, avis | admin |
| donnerAvis | id_utilisateur, id_produit, note, commentaire | — | Crée l'avis du client, ou le remplace s'il existe déjà (RG22) | client |
| avisProduit | id_produit | jeu de résultats | Avis d'un produit ; l'auteur est affiché sous la forme « Alice M. » | client |
| annulerCommandesImpayees | délai en heures | nombre de commandes annulées | Annule les commandes en attente depuis plus que le délai (RG21) ; appelée par l'événement planifié | admin |
| afficherProduitsCategorie *(curseur)* | id_categorie | jeu de résultats | Produits d'une catégorie avec rang, prix formaté et disponibilité | client, admin |
| alerteStockFaible *(curseur)* | seuil | jeu de résultats | Produits sous le seuil, avec la quantité à recommander | admin |
| rapportVentesMensuel *(curseur)* | année, mois | jeu de résultats | Chiffre d'affaires et articles vendus par catégorie | admin |

## 14. Déclencheurs (triggers)

| Trigger | Table | Moment | Règle | Action |
|---|---|---|---|---|
| trg_details_before_insert | details_commandes | BEFORE INSERT | RG12 | Vérifie que la commande est modifiable, que le produit est actif et que le stock suffit (avec verrou `FOR UPDATE`). |
| trg_details_after_insert | details_commandes | AFTER INSERT | RG13 | **Décrémente le stock** et recalcule `montant_total`. |
| trg_commandes_before_update | commandes | BEFORE UPDATE | RG14 | N'autorise que les transitions du cycle de vie : `en_attente → payee → expediee → livree`, annulation depuis `en_attente` ou `payee`. |
| trg_commandes_after_update | commandes | AFTER UPDATE | RG13, RG17 | Annulation : remet les produits en stock et rembourse le paiement. |
| trg_produits_after_update | produits | AFTER UPDATE | RG19 | Écrit chaque changement de stock ou de prix dans `historique_produits`. |
| trg_produits_before_delete | produits | BEFORE DELETE | RG7 | Refuse la suppression d'un produit déjà commandé. |
| trg_avis_before_insert | avis | BEFORE INSERT | RG22 | Refuse l'avis si le client n'a aucune commande livrée contenant ce produit. |

## 14 bis. Événement planifié

| Événement | Fréquence | Règle | Action |
|---|---|---|---|
| evt_annuler_commandes_impayees | toutes les heures | RG21 | `CALL annulerCommandesImpayees(48)` : les commandes en attente depuis plus de 48 h sont annulées, et `trg_commandes_after_update` remet leurs produits en stock. |

## 15. Rôles et comptes MySQL

| Rôle | Compte | Privilèges |
|---|---|---|
| role_client | app_client | `SELECT` sur v_catalogue et v_categories ; `EXECUTE` sur les procédures client. **Aucun accès direct aux tables.** |
| role_admin | app_admin | `SELECT`, `INSERT`, `UPDATE`, `DELETE` sur categories, produits, commandes, details_commandes et livraisons. `SELECT` sur adresses, utilisateurs_adresses et historique_produits ; `SELECT`, `DELETE` sur avis (modération). Sur utilisateurs : uniquement `SELECT (id_utilisateur)` et `UPDATE (role, actif)`. Lecture des vues. `EXECUTE` sur toutes les routines. `REVOKE DELETE` sur commandes et details_commandes. |
| role_backup | ecommerce_backup | `SELECT`, `SHOW VIEW`, `TRIGGER`, `LOCK TABLES`, `EVENT`, `PROCESS`, `SHOW_ROUTINE` (pour `mysqldump`) |
