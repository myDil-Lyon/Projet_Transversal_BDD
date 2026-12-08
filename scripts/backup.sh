#!/usr/bin/env bash
# =====================================================================
# Sauvegarde quotidienne de la base « ecommerce » (étape 10)
#
#  - dump complet : tables, données, procédures, fonctions, triggers, vues
#  - compression gzip, horodatage dans le nom du fichier
#  - rotation : suppression des sauvegardes de plus de RETENTION_JOURS jours
#  - utilise le compte MySQL en lecture seule « ecommerce_backup »
#
# Sur le serveur (Oracle Cloud), mot de passe dans un fichier protégé :
#   ~/.my-backup.cnf  (chmod 600)
#     [mysqldump]
#     user=ecommerce_backup
#     password=<mot de passe>
#
# Planification quotidienne à 2 h du matin (crontab -e) :
#   0 2 * * * /var/www/ecommerce/scripts/backup.sh >> /var/log/ecommerce-backup.log 2>&1
#
# En local avec Docker :  DOCKER_CONTAINER=ecommerce-db ./scripts/backup.sh
# =====================================================================
set -euo pipefail

DB_NAME="${DB_NAME:-ecommerce}"
BACKUP_DIR="${BACKUP_DIR:-$(cd "$(dirname "$0")/.." && pwd)/backups}"
RETENTION_JOURS="${RETENTION_JOURS:-7}"
DOCKER_CONTAINER="${DOCKER_CONTAINER:-}"

HORODATAGE="$(date +%Y-%m-%d_%H%M%S)"
FICHIER="${BACKUP_DIR}/${DB_NAME}_${HORODATAGE}.sql.gz"

OPTIONS=(--single-transaction --routines --triggers --events
         --no-tablespaces --set-gtid-purged=OFF
         --default-character-set=utf8mb4 "$DB_NAME")

mkdir -p "$BACKUP_DIR"
echo "[$(date '+%F %T')] Début de la sauvegarde de ${DB_NAME}"

if [[ -n "$DOCKER_CONTAINER" ]]; then
  # Mode développement : mysqldump est exécuté dans le conteneur MySQL
  docker exec -e MYSQL_PWD="${BACKUP_PASSWORD:-backup_dev_password}" "$DOCKER_CONTAINER" \
    mysqldump -u ecommerce_backup "${OPTIONS[@]}" | gzip > "$FICHIER"
else
  # Mode serveur : identifiants lus dans le fichier d'options protégé
  mysqldump --defaults-extra-file="${HOME}/.my-backup.cnf" "${OPTIONS[@]}" | gzip > "$FICHIER"
fi

# Vérification : l'archive est lisible et le dump est complet
if ! gzip -t "$FICHIER" || ! zcat "$FICHIER" | tail -n 1 | grep -q "Dump completed"; then
  echo "[$(date '+%F %T')] ERREUR : sauvegarde invalide, fichier supprimé" >&2
  rm -f "$FICHIER"
  exit 1
fi

echo "[$(date '+%F %T')] OK : ${FICHIER} ($(du -h "$FICHIER" | cut -f1))"

# Rotation
find "$BACKUP_DIR" -name "${DB_NAME}_*.sql.gz" -type f -mtime +"$RETENTION_JOURS" -print -delete \
  | sed "s/^/[$(date '+%F %T')] Supprimé (> ${RETENTION_JOURS} j) : /"
