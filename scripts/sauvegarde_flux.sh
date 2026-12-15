#!/usr/bin/env bash
# =====================================================================
# Côté serveur : commande FORCÉE de la clé SSH réservée aux sauvegardes.
#
# La clé de l'agent GitHub (scripts/sauvegarde_github.py) ne peut rien faire
# d'autre que lancer ce script (option command="..." dans authorized_keys,
# sans terminal ni redirection de ports). Il fait une sauvegarde fraîche,
# puis envoie l'archive .sql.gz sur la sortie standard. Les messages vont
# sur la sortie d'erreur pour ne pas se mélanger aux données.
# =====================================================================
set -euo pipefail

# DOCKER_CONTAINER et BACKUP_PASSWORD (mêmes réglages que le cron de 2 h)
# shellcheck disable=SC1091
. "${HOME}/.comptoir-sauvegarde.env"

DOSSIER="${HOME}/comptoir/backups"
bash "${HOME}/comptoir/scripts/backup.sh" >&2

DERNIERE="$(ls -1t "${DOSSIER}"/ecommerce_*.sql.gz | head -n 1)"
cat "${DERNIERE}"
