# Déploiement sur un serveur web (étape 12)

Le site est en ligne : **https://88-96-61-243.sslip.io** (installé le 14/12/2026).

## Architecture

| Élément | Choix |
|---|---|
| Hébergeur | Oracle Cloud, offre Always Free, région en France |
| Machine | `VM.Standard.E2.1.Micro` : 1 Go de mémoire et 2 Go de swap |
| Système | Ubuntu 24.04 |
| Logiciels | Docker : MySQL 8.4, PHP 8.4 + Apache, et Caddy devant pour le HTTPS |
| Certificat | Let's Encrypt, obtenu et renouvelé par Caddy ([Caddyfile](../docker/Caddyfile)) |
| Configuration | [compose.prod.yml](../compose.prod.yml) |

Le serveur fait tourner les mêmes scripts SQL et le même code PHP que le PC de développement. Une machine virtuelle donne les droits nécessaires pour les rôles, les `GRANT` et la tâche planifiée.

## Étapes

1. **Réseau** : créer un VCN avec accès Internet (assistant « VCN Wizard »).
2. **Machine** : créer l'instance Ubuntu dans le sous-réseau **public**, avec une adresse IP publique, et télécharger la clé SSH privée.
3. **Pare-feu Oracle** : ajouter deux règles d'entrée TCP, ports 80 et 443, source `0.0.0.0/0`.
4. **Préparation** : se connecter en SSH, ajouter 2 Go de swap, installer Docker.
5. **Code** : copier la branche depuis le PC (`git archive`), sans déposer de jeton GitHub sur le serveur.
6. **Secrets** : écrire un `.env` propre au serveur (`APP_ENV=prod`, mots de passe aléatoires).
7. **Base** : démarrer MySQL seul (`docker compose -f compose.prod.yml up -d --wait db`), les scripts de `database/` la créent.
8. **Mots de passe** : avant d'ouvrir le site, changer ceux des comptes MySQL (`ALTER USER`) et ceux des comptes de démonstration.
9. **Site** : `docker compose -f compose.prod.yml up -d --build`.
10. **Sauvegarde** : programmer `scripts/backup.sh` chaque nuit à 2 h (`crontab -e`).

## Différences avec le développement

| | Développement | Serveur |
|---|---|---|
| Port du site | 8080 | 443 (le port 80 redirige) |
| MySQL | port 3307 sur le PC | aucun port publié |
| phpMyAdmin | port 8081 | non lancé |
| Mots de passe | ceux du dépôt | aléatoires, hors du dépôt |
| Erreurs PHP | affichées | masquées |

## Vérifications faites

| Vérification | Résultat |
|---|---|
| Accueil, fiche produit, connexion, feuille de style, image | réponse 200 |
| Connexion administrateur et client | pages réservées accessibles |
| Mauvais mot de passe | accès refusé |
| Ancien mot de passe de développement MySQL | refusé |
| `.env` et scripts SQL depuis le navigateur | introuvables (404) |
| Ports 3306, 3307 et 8081 depuis Internet | fermés |
| Sauvegarde lancée à la main | fichier créé et contrôlé |

## Mise à niveau, relances et sauvegarde hors serveur (15/12/2026)

- **Mise à niveau de la base** : `database/migrations/001_securite_justificatifs.sh` (sauvegarde automatique, données conservées). Elle a été appliquée au serveur ; les fichiers du site ont été copiés avec `git archive`, puis le conteneur web a été reconstruit.
- **Relances** : cron à 9 h, `docker exec ecommerce-web php /var/www/html/scripts/relances.php`, avec le compte `app_notifications` (variables `DB_NOTIFICATIONS_USER` et `DB_NOTIFICATIONS_PASSWORD` du `.env`). Les réglages SMTP du `.env` servent à l'envoi.
- **Sauvegarde hors serveur** : GitHub Actions, voir [12_securite_procedures_et_sauvegarde.md](12_securite_procedures_et_sauvegarde.md).
- Le fichier `.env` du serveur doit rester **lisible par le conteneur web** (droits 644) : avec 600, Apache ne peut plus le lire et le site affiche des avertissements.

## Limites

- Le nom `88-96-61-243.sslip.io` vient d'un service gratuit qui pointe sur l'adresse du serveur : un vrai nom de domaine serait préférable.
- Les sauvegardes restent sur la même machine : une copie externe serait à ajouter.
- Une machine gratuite restée inactive peut être récupérée par l'hébergeur.
