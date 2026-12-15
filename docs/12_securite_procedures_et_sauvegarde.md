# Sécurité renforcée des procédures et sauvegarde hors serveur

Ce document décrit les améliorations demandées après la revue des procédures stockées : justificatifs obligatoires pour les fournisseurs, relance par e-mail, journal d'audit, blocage des connexions, index, et sauvegarde conservée hors du serveur.

## 1. Vue d'ensemble

| Amélioration | Où elle vit | Ce qu'elle apporte |
|---|---|---|
| Pièces justificatives | table `justificatifs`, `deposerJustificatif`, `mesJustificatifs`, `lireJustificatif`, fonction `piecesManquantes` | un fournisseur ne peut être approuvé que si son dossier est complet |
| Relance des dossiers incomplets | curseur `relancerDossiersIncomplets`, table `notifications`, `scripts/relances.php` | un e-mail part vers le fournisseur à qui il manque une pièce |
| Journal d'audit | table `journal_audit`, 4 triggers, vue `v_journal_audit`, page `/admin/journal` | savoir qui a fait quoi, sans pouvoir effacer la trace |
| Blocage des connexions | table `tentatives_connexion`, `enregistrerEchecConnexion`, `reinitialiserEchecsConnexion` | 5 échecs sur un e-mail bloquent la connexion 15 minutes |
| Optimisation | index `idx_commandes_statut`, `idx_produits_vente`, `idx_fournisseurs_statut` | requêtes de l'administration et du catalogue sans parcourir toute la table |
| Sauvegarde hors serveur | `scripts/sauvegarde_github.py`, `.github/workflows/sauvegarde.yml` | une copie chiffrée conservée par GitHub, même si le serveur et le PC sont perdus |

## 2. Pièces justificatives

- Deux pièces par fournisseur : `kbis` et `identite` (clé unique `id_fournisseur + type` : redéposer remplace l'ancienne).
- PDF, PNG ou JPEG, 2 Mo au plus. **PHP** lit les premiers octets du fichier pour connaître son vrai format (l'extension et le type annoncé par le navigateur ne comptent pas). **La base** refait ses contrôles et calcule elle-même la taille et l'empreinte SHA-256 : elle ne croit pas PHP.
- Le fichier circule en base64 vers la procédure, qui le décode (`FROM_BASE64`) et le range dans une colonne `MEDIUMBLOB`.
- `deciderFournisseur` refuse d'approuver un dossier incomplet : la règle est dans la base, pas seulement dans l'interface.
- Seul l'administrateur ouvre une pièce, par `lireJustificatif` : chaque ouverture est inscrite au journal (`justificatif_consulte`). Le fichier est servi avec `X-Content-Type-Options: nosniff` et `Content-Security-Policy: default-src 'none'; sandbox` ; un PDF est téléchargé, une image est affichée.
- Le fournisseur ne peut pas relire ses pièces : il voit seulement leur nom, leur taille et le début de l'empreinte.

## 3. Relance par curseur

`relancerDossiersIncomplets(délai)` parcourt avec un curseur les fournisseurs en attente ou approuvés, actifs, avec un compte réellement activé, à qui il manque une pièce et qui n'ont pas été relancés depuis `délai` jours. Pour chacun elle :

1. crée une ligne dans `notifications` (statut `a_envoyer`) avec le message ;
2. met à jour `derniere_relance` (une relance par délai au plus) ;
3. écrit `relance_dossier` dans le journal ;
4. renvoie le nombre de relances créées.

`scripts/relances.php` (lancé chaque jour à 9 h par cron sur le serveur) appelle la procédure, puis envoie les messages en attente par SMTP et appelle `marquerNotification`. Un message qui échoue est retenté, puis passe en `echec` au bout de 3 essais. Sans `SMTP_HOST`, rien n'est envoyé et les messages restent en file.

Le script se connecte avec un compte MySQL **dédié**, `app_notifications` (rôle `role_notifications`), qui ne peut exécuter que trois procédures. Le site web ne l'utilise jamais.

Les e-mails sont envoyés en HTML avec le logo de Comptoir intégré, et en version texte de secours.

## 4. Journal d'audit

Quatre triggers inscrivent les actions sensibles : `trg_produits_audit` (prix, activation, validation), `trg_fournisseurs_audit` (décision), `trg_commandes_audit` (changement de statut), `trg_utilisateurs_audit` (rôle, activation, changement de mot de passe, **sans jamais recopier la valeur**). Les procédures ajoutent `justificatif_consulte`, `relance_dossier` et `connexion_bloquee`.

La colonne `compte` contient `USER()`, le compte MySQL réel. Aucun compte applicatif ne peut modifier ou supprimer le journal : l'administrateur ne le lit que par la vue `v_journal_audit`.

## 5. Blocage des tentatives de connexion

`Utilisateur::authentifier` appelle `enregistrerEchecConnexion` à chaque échec et `reinitialiserEchecsConnexion` à chaque succès. Au cinquième échec de suite, `obtenirUtilisateurParEmail` répond « Trop de tentatives de connexion. Réessayez dans N minute(s). » pendant 15 minutes. Les traces de plus d'un jour sont effacées : la table ne grossit pas.

Le compteur suit l'**e-mail**, pas l'adresse IP : cela protège un compte ciblé même si l'attaquant change d'adresse. Contrepartie : quelqu'un peut bloquer 15 minutes le compte d'un autre en se trompant exprès. Pour un site de cette taille, c'est un compromis acceptable.

## 6. Optimisation

Mesure sur 300 000 commandes (copie de la table, base de test) :

| Requête | Sans index | Avec `idx_commandes_statut` |
|---|---|---|
| `COUNT(*) … WHERE statut = 'payee'` | parcours des 300 000 lignes : **63,6 ms** | lecture de 300 lignes dans l'index : **0,08 ms** |

`idx_produits_vente (id_categorie, actif, validation)` sert le catalogue (`v_catalogue`) et remplace l'index simple sur la catégorie, devenu inutile.

## 7. Mettre à niveau une base existante

`database/migrations/001_securite_justificatifs.sh` met à niveau une base déjà installée **sans toucher aux données** : sauvegarde préalable, nouvelles tables et index, recréation des routines, triggers et vues, droits. Relancé, il répond « Déjà migrée ». Il ne remet pas les mots de passe de développement (contrairement à `07_roles_grants.sql`).

Testé sur une copie d'une ancienne base : même schéma, mêmes routines, mêmes droits qu'une installation neuve, données conservées. Appliqué au serveur le 15/12/2026.

## 8. Sauvegarde hors serveur (agent Python sur GitHub)

```
GitHub Actions (3 h 30 UTC)            Serveur Oracle
  scripts/sauvegarde_github.py  --SSH-->  sauvegarde_flux.sh (commande forcée)
        │                                   └─ backup.sh : mysqldump → .sql.gz
        ├─ vérifie le dump (gzip, « Dump completed », tables)
        ├─ chiffre en AES-256-GCM (clé dérivée par scrypt)
        └─ dépose le .enc en artefact (conservé 90 jours)
```

**Pourquoi c'est sûr**
- La clé SSH de l'agent est **dédiée** et **limitée** : dans `authorized_keys`, elle est liée à `command="…/sauvegarde_flux.sh"`, sans terminal, sans redirection de ports. Si elle fuitait, on ne pourrait rien faire de plus que déclencher une sauvegarde.
- La clé d'hôte du serveur est **épinglée** (`StrictHostKeyChecking=yes`) : l'agent refuse de parler à un faux serveur.
- Les sauvegardes contiennent des pièces d'identité : elles sont **chiffrées avant d'être déposées**. L'en-tête du fichier est authentifié ; un fichier altéré ou une mauvaise phrase sont refusés.
- Les secrets (`SERVER_HOST`, `SERVER_USER`, `SERVER_SSH_KEY`, `SERVER_HOST_KEY`, `BACKUP_PASSPHRASE`) sont des secrets du dépôt GitHub : jamais dans le code, jamais affichés dans les journaux.
- Les actions GitHub utilisées sont épinglées sur leur empreinte exacte, et le workflow n'a que le droit de lire le dépôt.

**Si le serveur et le PC sont perdus**
1. Télécharger l'artefact `sauvegarde-N` depuis l'onglet *Actions* du dépôt.
2. `BACKUP_PASSPHRASE=<phrase> python scripts/sauvegarde_github.py dechiffrer comptoir.sql.gz.enc`
3. `gunzip -c comptoir.sql.gz.enc.sql.gz | mysql -u root -p ecommerce` sur un nouveau MySQL, puis redéployer le code depuis GitHub.

⚠️ **La phrase secrète ne doit pas être uniquement sur le PC** : sans elle, les sauvegardes sont illisibles. Elle est dans le fichier d'accès du serveur ; il faut en garder une copie ailleurs (gestionnaire de mots de passe, autre personne de l'équipe).

**À savoir**
- GitHub ne lance un workflow planifié (`schedule`) que s'il se trouve sur la branche par défaut (`main`).
- Les sauvegardes sont aussi faites localement sur le serveur chaque jour à 2 h (7 jours conservés).
- GitHub prévient par e-mail le propriétaire du dépôt si le workflow échoue.
