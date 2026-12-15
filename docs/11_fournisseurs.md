# Rôle fournisseur (branche `fournisseur`)

Un fournisseur tient une boutique et propose des produits. **Rien n'est en ligne sans la validation de l'administrateur.**

## Parcours

1. **Entrée**, au choix :
   - inscription sur `/devenir-fournisseur` avec une présentation de l'activité ; l'administrateur approuve ou refuse ;
   - compte créé par l'administrateur (`/admin/fournisseurs`) ; le fournisseur reçoit un lien d'invitation pour choisir son mot de passe.
2. **Produits** : ajoutés sur `/fournisseur`, ils sont « en attente ».
3. **Validation** : l'administrateur accepte, ou refuse avec un motif.
4. **Modification** : changer la fiche ou le prix renvoie le produit en validation ; changer seulement le stock ne le retire pas.

Les commandes restent gérées par l'administrateur (paiement, expédition, livraison).

## Dans la base

- Table `fournisseurs` (une ligne par compte fournisseur) ; la base compte 12 tables.
- Table `justificatifs` : un Kbis et une pièce d'identité par fournisseur (PDF, PNG ou JPEG, 2 Mo). Tant que le dossier est incomplet, l'administrateur ne peut pas approuver la boutique, et un e-mail de relance est envoyé chaque jour au fournisseur (curseur `relancerDossiersIncomplets`). Le fournisseur dépose ses pièces sur `/fournisseur/dossier` ; l'administrateur les ouvre depuis la page Fournisseurs. Détail : [12_securite_procedures_et_sauvegarde.md](12_securite_procedures_et_sauvegarde.md).
- `produits` : `id_fournisseur` (vide pour un produit de Comptoir), `validation`, `motif_refus`.
- Un produit non validé est absent de `v_catalogue` et le trigger `trg_details_before_insert` empêche de le commander.
- Vue `v_fournisseurs` pour l'administrateur : ni mot de passe ni jeton.

| Procédure | Appelée par |
|---|---|
| `inscrireFournisseur`, `activerInvitation` | site public (`role_client`) |
| `inviterFournisseur`, `renouvelerInvitation`, `deciderFournisseur`, `validerProduit` | administrateur (`role_admin`) |
| `maBoutique`, `produitsFournisseur`, `ajouterProduitFournisseur`, `modifierProduitFournisseur` | fournisseur (`role_fournisseur`) |
| `creerCompteFournisseur` | interne, appelée par les deux procédures de création |

## Paramètres du compte (tous les rôles)

Sur `/mon-compte/parametres` : modifier son nom, son prénom et son e-mail, ou changer de mot de passe. Le mot de passe actuel est demandé dans les deux cas. Un fournisseur approuvé peut aussi renommer sa boutique. Procédures : `modifierProfil`, `modifierMotDePasse` (`role_client`) et `renommerBoutique` (`role_fournisseur`).

## Sécurité

- `role_fournisseur` (compte `app_fournisseur`) n'a aucun accès aux tables : il n'exécute que ses cinq procédures, qui ne touchent qu’à ses produits et à sa boutique.
- L'invitation est un jeton aléatoire, valable 7 jours et utilisable une fois. La base n'en garde que l'empreinte SHA-256.
- L'adresse du lien vient de la configuration (`APP_URL`), jamais de la requête.

## E-mails

En développement, ils arrivent dans Mailpit : http://localhost:8025. En production, renseigner un serveur SMTP dans `.env` (voir `.env.example`). Sans serveur SMTP, le lien d'invitation est affiché à l'administrateur, qui le transmet lui-même.

## Comptes de démonstration (en local)

| E-mail | Mot de passe | Situation |
|---|---|---|
| nadia.durand@mail.test | Client123! | boutique « Atelier Nadia » approuvée, 3 produits |
| hugo.petit@mail.test | Client123! | demande « Hugo Sport » en attente |

La base doit être recréée après avoir changé de branche : `docker compose down -v && docker compose up -d`.
