# Les scripts SQL de Comptoir

Ce document explique chaque script de ce dossier : à quoi il sert, ce qu'il contient, et pourquoi il est écrit ainsi.

## Ordre d'exécution

Au **premier démarrage** de MySQL (base vide), Docker exécute les fichiers `.sql` de ce dossier dans l'ordre alphabétique, d'où leur numéro. Chaque script a besoin des précédents : on ne peut pas créer une vue avant ses tables, ni donner un droit sur une procédure qui n'existe pas.

| Script | Rôle | Contenu |
|---|---|---|
| [00_database.sql](00_database.sql) | Créer la base | base `ecommerce` |
| [01_schema.sql](01_schema.sql) | Créer les tables | 12 tables (8 métier, 4 techniques) |
| [02_functions.sql](02_functions.sql) | Calculer | 2 fonctions |
| [03_procedures.sql](03_procedures.sql) | Agir sur les données | 35 procédures |
| [04_triggers.sql](04_triggers.sql) | Réagir automatiquement | 7 triggers |
| [05_cursors.sql](05_cursors.sql) | Parcourir ligne par ligne | 3 procédures à curseur |
| [06_views.sql](06_views.sql) | Montrer une partie des données | 8 vues |
| [07_roles_grants.sql](07_roles_grants.sql) | Protéger | 5 rôles, 5 comptes MySQL |
| [08_seed.sql](08_seed.sql) | Remplir pour la démonstration | catégories, produits, comptes, commandes |

Si la base existe déjà, **modifier un script ne change rien**. Pour repartir de zéro en local : `docker compose down -v` puis `docker compose up -d`. Attention, `-v` **efface toutes les données**. Ne jamais le faire sur le serveur.

## 00_database.sql : la base

Crée la base `ecommerce` si elle n'existe pas, en `utf8mb4` (tous les caractères : accents, `€`, emojis). La collation `utf8mb4_0900_ai_ci` compare les textes sans tenir compte des majuscules ni des accents.

## 01_schema.sql : les tables

| Table | Ce qu'elle stocke | Points à retenir |
|---|---|---|
| `utilisateurs` | administrateurs, clients, fournisseurs | e-mail unique ; mot de passe **haché**, jamais en clair |
| `fournisseurs` | la boutique d'un fournisseur | clé primaire = `id_utilisateur` (une boutique par compte) ; statut `en_attente`, `approuve`, `refuse` |
| `categories` | les 10 rayons | nom unique |
| `produits` | le catalogue | `id_fournisseur` vide = produit de Comptoir ; `actif` = en vente ; `validation` = accepté ou non par l'administrateur |
| `commandes` | les commandes | statut `en_attente` → `payee` → `expediee` → `livree`, ou `annulee` |
| `details_commandes` | les lignes d'une commande | clé composée (commande, produit) ; `prix_unitaire` = prix payé |
| `paiements` | un paiement par commande | ni numéro de carte complet ni CVV, seulement les 4 derniers chiffres |
| `livraisons` | adresse et suivi | une livraison par commande |

**Associations** : un client a plusieurs commandes (1-n) ; une commande contient plusieurs produits et un produit est dans plusieurs commandes (n-n, résolue par `details_commandes`).

**Contraintes**
- `CHECK` : prix et stock jamais négatifs, quantité toujours supérieure à 0.
- `UNIQUE` : un e-mail, un nom de boutique, un paiement et une livraison par commande.
- `ON DELETE RESTRICT` : impossible de supprimer un produit déjà commandé ou un client qui a des commandes. L'historique est protégé.
- `ON DELETE CASCADE` : les lignes et la livraison suivent leur commande ; la boutique suit son compte.

**Pourquoi recopier le prix dans `details_commandes` ?** Si le prix du catalogue change, les anciennes commandes gardent le prix réellement payé.

## 02_functions.sql : la fonction

`totalCommande(id_commande)` renvoie la somme des `quantité × prix_unitaire` d'une commande (0 si elle n'a aucune ligne). Elle est demandée par le sujet et utilisée par un trigger et par `enregistrerPaiement`.

Une **fonction** renvoie une valeur et s'utilise dans une requête. Une **procédure** se lance avec `CALL` et peut modifier les données.

## 03_procedures.sql : les procédures

Le site ne modifie presque jamais les tables lui-même : il appelle des procédures. Trois idées reviennent partout.

- **Vérifier** les paramètres, puis refuser avec `SIGNAL SQLSTATE '45000'` et un message lisible.
- **Transaction** quand plusieurs tables changent : tout est enregistré (`COMMIT`) ou rien (`ROLLBACK`).
- **Pas d'injection SQL** : les paramètres sont typés et jamais collés dans le texte d'une requête.

### Commandes et produits

| Procédure | Ce qu'elle fait |
|---|---|
| `ajouterProduit` | vérifie nom, prix, stock et catégorie, puis crée le produit et renvoie son numéro |
| `passerCommande` | reçoit le panier en JSON ; crée la commande, ses lignes et sa livraison dans une transaction |
| `enregistrerPaiement` | passe SA commande de `en_attente` à `payee` et crée le paiement |
| `annulerCommande` | annule SA commande non expédiée (un trigger remet le stock) |
| `mesCommandes` | liste les commandes d'un client |
| `detailCommande` | affiche les lignes d'une commande, seulement à son propriétaire |
| `expedierCommande` | commande `payee` → `expediee`, avec transporteur et numéro de suivi |
| `confirmerLivraison` | commande `expediee` → `livree` |
| `exporterCommandesCSV` | produit le fichier CSV d'une période ; neutralise les cellules commençant par `=`, `+`, `-`, `@` pour qu'un tableur ne les exécute pas |

### Comptes et paramètres

| Procédure | Ce qu'elle fait |
|---|---|
| `inscrireUtilisateur` | crée un compte client (le mot de passe arrive déjà haché par PHP) |
| `obtenirUtilisateurParEmail` | renvoie un compte actif et son hachage ; PHP compare avec `password_verify` |
| `modifierProfil` | change nom, prénom et e-mail |
| `modifierMotDePasse` | enregistre le nouveau hachage (PHP a vérifié l'ancien avant) |

### Fournisseurs

Un fournisseur arrive de deux façons : il s'inscrit et l'administrateur décide, ou l'administrateur crée son compte et lui envoie une invitation.

| Procédure | Ce qu'elle fait |
|---|---|
| `creerCompteFournisseur` | partie commune aux deux entrées ; appelée seulement par d'autres procédures |
| `inscrireFournisseur` | inscription en ligne, avec une justification d'au moins 20 caractères ; statut `en_attente` |
| `inviterFournisseur` | compte créé par l'administrateur, déjà approuvé, sans mot de passe utilisable |
| `renouvelerInvitation` | nouveau lien valable 7 jours, si le compte n'est pas activé |
| `activerInvitation` | l'invité choisit son mot de passe ; le lien ne sert qu'une fois |
| `deciderFournisseur` | approuve ou refuse une demande en attente |
| `maBoutique` | nom et statut de sa boutique |
| `produitsFournisseur` | ses produits seulement |
| `ajouterProduitFournisseur` | boutique approuvée obligatoire ; le produit est créé `en_attente` |
| `modifierProduitFournisseur` | son produit seulement ; changer la fiche ou le prix le renvoie en validation, changer le stock non |
| `validerProduit` | l'administrateur accepte, ou refuse avec un motif obligatoire |
| `renommerBoutique` | change le nom d'une boutique approuvée |

**Le jeton d'invitation** : la base ne garde que son empreinte SHA-256. Quelqu'un qui lirait la base ne pourrait pas reconstituer le lien.

## 04_triggers.sql : les déclencheurs

Un trigger s'exécute tout seul quand une table change. Même un programme qui écrirait directement dans la table ne peut pas l'éviter.

| Trigger | Quand | Ce qu'il fait |
|---|---|---|
| `trg_details_before_insert` | avant d'ajouter une ligne | vérifie que le produit est en vente, validé et en stock ; impose le prix du catalogue |
| `trg_details_after_insert` | après l'ajout | retire la quantité du stock et recalcule le total de la commande |
| `trg_commandes_after_update` | après un changement de commande | si elle devient `annulee` : remet les produits en stock et passe le paiement à `rembourse` |

- **`FOR UPDATE`** verrouille le produit pendant la vérification : deux clients ne peuvent pas acheter le même dernier article.
- **Le prix vient de la base**, pas du navigateur : un client ne peut pas le falsifier.

## 05_cursors.sql : les curseurs

Un curseur lit le résultat d'une requête **une ligne à la fois**. Le schéma est toujours le même : `DECLARE` le curseur, `OPEN`, `FETCH` dans une boucle, `CLOSE`. Le `CONTINUE HANDLER FOR NOT FOUND` signale qu'il n'y a plus de lignes.

| Procédure | Ce qu'elle fait |
|---|---|
| `afficherProduitsCategorie` | prépare l'affichage d'une catégorie : rang, prix formaté, « En stock », « Stock faible » (moins de 10) ou « Rupture » |
| `relancerDossiersIncomplets` | crée une notification pour chaque fournisseur à qui il manque une pièce justificative (une relance par délai), met à jour `derniere_relance` et journalise ; le script `scripts/relances.php` envoie ensuite les e-mails |
| `alerteStockFaible` | liste les produits sous un seuil, niveau `CRITIQUE` ou `FAIBLE`, et la quantité à commander pour remonter à 3 fois le seuil |

Les résultats passent par une **table temporaire**, visible seulement par la connexion en cours et supprimée à la fin.

## 06_views.sql : les vues

Une vue est une requête enregistrée qu'on lit comme une table. Elle permet de montrer certaines colonnes et d'en cacher d'autres.

| Vue | Montre | Cache ou filtre |
|---|---|---|
| `v_catalogue` | produits, catégorie, boutique | les produits retirés ou non validés |
| `v_categories` | catégories et nombre de produits en vente | |
| `v_commandes` | commande, nom du client, suivi, adresse | le reste du compte client |
| `v_details_commandes` | lignes avec le nom du produit et le sous-total | |
| `v_paiements_securises` | montant, méthode, `**** **** **** 4242` | le jeton et le titulaire |
| `v_fournisseurs` | boutique, contact, statut, pièces manquantes | le mot de passe et le jeton d'invitation |
| `v_justificatifs` | type, nom, taille, empreinte, date | le contenu du fichier |
| `v_journal_audit` | qui, quoi, quand | (lecture seule) |

## 07_roles_grants.sql : les droits

Principe du **moindre privilège** : chaque compte ne reçoit que le nécessaire. Si le site était piraté, l'attaquant n'aurait que les droits du compte utilisé.

| Rôle | Compte MySQL | Droits |
|---|---|---|
| `role_client` | `app_client` | lit le catalogue et appelle des procédures ; **aucune table** |
| `role_fournisseur` | `app_fournisseur` | lit les catégories et appelle 7 procédures : sa boutique et le dépôt de ses pièces |
| `role_admin` | `app_admin` | gère les produits, lit commandes, paiements masqués et fournisseurs ; ni mots de passe ni paiements bruts |
| `role_backup` | `ecommerce_backup` | lecture seule, pour la sauvegarde |
| `role_notifications` | `app_notifications` | exécute 3 procédures (relances et file d'envoi) ; utilisé seulement par `scripts/relances.php` |

- **`GRANT`** donne un droit, **`REVOKE`** le retire. Ici, `REVOKE DELETE ON produits` empêche l'administrateur de supprimer un produit : il le retire de la vente.
- **`SQL SECURITY DEFINER`** (valeur par défaut) : une procédure s'exécute avec les droits de son créateur. On peut donc autoriser `CALL` sans donner accès aux tables.

⚠️ Les mots de passe écrits dans ce script sont ceux du **développement**. Sur le serveur ils sont différents. Ne pas rejouer ce script sur le serveur : il les remettrait à ces valeurs.

## Sécurité renforcée : pièces, audit, blocage, index

Quatre tables techniques s'ajoutent aux huit tables métier :

| Table | Rôle |
|---|---|
| `justificatifs` | pièces des fournisseurs (Kbis, identité), PDF/PNG/JPEG de 2 Mo au plus, empreinte SHA-256 calculée par la base |
| `notifications` | file des e-mails de relance (`a_envoyer`, `envoyee`, `echec`, 3 essais) |
| `journal_audit` | trace des actions sensibles, remplie par 4 triggers et par les procédures |
| `tentatives_connexion` | échecs de connexion par e-mail ; 5 échecs bloquent 15 minutes |

La fonction `piecesManquantes` dit ce qu'il manque à un dossier ; `deciderFournisseur` refuse d'approuver un dossier incomplet. Détail, mesures et sauvegarde hors serveur : [docs/12_securite_procedures_et_sauvegarde.md](../docs/12_securite_procedures_et_sauvegarde.md).

## migrations/ : mettre à niveau une base existante

`migrations/001_securite_justificatifs.sh` ajoute tout ce qui précède à une base déjà installée, sans toucher aux données : sauvegarde préalable, tables et index, routines, triggers, vues, droits. Relancé, il répond « Déjà migrée ». Contrairement à `07_roles_grants.sql`, il ne remet pas les mots de passe de développement.

## 08_seed.sql : les données de démonstration

- 10 catégories et 100 produits.
- 1 administrateur, 3 clients, 2 fournisseurs : « Atelier Nadia » (approuvée, 3 produits) et « Hugo Sport » (en attente). Les mots de passe de démonstration sont indiqués dans le [README du projet](../README.md) et en tête du script.
- 3 pièces justificatives : « Atelier Nadia » a un dossier complet, « Hugo Sport » n'a que le Kbis (il sera relancé).
- 4 commandes passées **avec les procédures**, ce qui teste aussi les triggers : une payée, une expédiée, une annulée, une livrée.

## tests/ : vérifier que tout fonctionne

Ces scripts ne sont pas lancés au démarrage. Les lignes marquées `ERREUR ATTENDUE` **doivent échouer** : c'est la preuve que la protection marche.

| Script | Compte | Vérifie |
|---|---|---|
| [test_scenarios.sql](tests/test_scenarios.sql) | `root` | les règles : stock, transaction, cycle de vie, annulation, export |
| [test_privileges.sql](tests/test_privileges.sql) | `app_client` | les droits : lecture des tables, modification des prix et actions d'administrateur refusées |

Les commandes pour les lancer sont dans le [README du projet](../README.md). `test_scenarios.sql` ajoute et modifie des données : à lancer en local seulement.

## Questions probables à la soutenance

| Question | Réponse courte |
|---|---|
| Pourquoi des procédures ? | règles au même endroit, et aucun droit direct sur les tables |
| Pourquoi des triggers ? | la règle s'applique quel que soit le programme qui écrit |
| À quoi sert la transaction de `passerCommande` ? | si un article manque, aucune partie de la commande n'est enregistrée |
| Vue ou table ? | la vue ne stocke rien, elle montre une partie des tables |
| Comment sont protégés les mots de passe ? | hachés par `password_hash()` en PHP ; la base ne voit jamais le mot de passe |
| Comment évitez-vous l'injection SQL ? | requêtes préparées en PHP et paramètres typés dans les procédures |
