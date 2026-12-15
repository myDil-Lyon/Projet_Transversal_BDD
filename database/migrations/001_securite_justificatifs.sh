#!/usr/bin/env bash
# =====================================================================
# Migration 001 : met à niveau une base déjà installée
#   - pièces justificatives des fournisseurs, relances par e-mail (curseur)
#   - journal d'audit, blocage des tentatives de connexion
#   - index du catalogue et des commandes
#
# Une installation neuve n'en a pas besoin : les scripts 01 à 08 contiennent déjà tout.
# Les données ne sont pas touchées. Une sauvegarde est faite avant la migration,
# et relancer le script ne fait rien (« Déjà migrée »).
#
# Usage (depuis la racine du projet) :
#   MYSQL_ROOT_PASSWORD=... NOTIFICATIONS_PASSWORD=... \
#     bash database/migrations/001_securite_justificatifs.sh [conteneur]
#   DEMO=1 ajoute aussi les pièces de démonstration (base de développement).
# =====================================================================
set -euo pipefail

BASE="$(cd "$(dirname "$0")/.." && pwd)"
CONTENEUR="${1:-ecommerce-db}"
: "${MYSQL_ROOT_PASSWORD:?MYSQL_ROOT_PASSWORD manquant}"
: "${NOTIFICATIONS_PASSWORD:?NOTIFICATIONS_PASSWORD manquant (mot de passe du nouveau compte app_notifications)}"

sql() { docker exec -i -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$CONTENEUR" mysql -uroot --default-character-set=utf8mb4 ecommerce "$@"; }

deja="$(sql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='ecommerce' AND table_name='justificatifs'")"
if [ "$deja" = "1" ]; then echo "Déjà migrée : rien à faire."; exit 0; fi

echo "1/5 Sauvegarde avant migration"
mkdir -p "$BASE/../backups"
docker exec -e MYSQL_PWD="$MYSQL_ROOT_PASSWORD" "$CONTENEUR" mysqldump -uroot --single-transaction --routines --triggers \
  --no-tablespaces --set-gtid-purged=OFF --default-character-set=utf8mb4 ecommerce \
  | gzip > "$BASE/../backups/avant-migration-001_$(date +%Y-%m-%d_%H%M%S).sql.gz"
umask 077

echo "2/5 Tables et index"
sql <<'SQL'
ALTER TABLE fournisseurs ADD COLUMN derniere_relance DATETIME NULL AFTER invitation_expire,
                         ADD KEY idx_fournisseurs_statut (statut);
-- le nouvel index composite sert aussi de clé étrangère : l'ancien index devient inutile
ALTER TABLE produits ADD KEY idx_produits_vente (id_categorie, actif, validation),
                     DROP INDEX fk_produits_categorie;
ALTER TABLE commandes ADD KEY idx_commandes_statut (statut);
SQL
# les 4 nouvelles tables : même texte que 01_schema.sql
sed -n '/^-- Pièces justificatives des fournisseurs/,$p' "$BASE/01_schema.sql" | sql

echo "3/5 Fonctions, procédures, triggers et vues (recréés depuis les scripts)"
sql -N -e "SELECT CONCAT('DROP TRIGGER IF EXISTS ', trigger_name, ';') FROM information_schema.triggers WHERE trigger_schema='ecommerce'
           UNION ALL SELECT CONCAT('DROP ', routine_type, ' IF EXISTS ', routine_name, ';') FROM information_schema.routines WHERE routine_schema='ecommerce'" | sql
for f in 02_functions 03_procedures 04_triggers 05_cursors 06_views; do sql < "$BASE/$f.sql"; done

echo "4/5 Droits (le rôle et le compte des e-mails sont nouveaux)"
{
  echo "CREATE ROLE IF NOT EXISTS role_notifications;"
  echo "CREATE USER IF NOT EXISTS 'app_notifications'@'%' IDENTIFIED BY '$NOTIFICATIONS_PASSWORD';"
  grep -E '^(GRANT|REVOKE) ' "$BASE/07_roles_grants.sql"
  echo "SET DEFAULT ROLE ALL TO 'app_notifications'@'%';"
} | sql

if [ "${DEMO:-}" = "1" ]; then
  echo "    pièces de démonstration"
  grep -E '^CALL deposerJustificatif' "$BASE/08_seed.sql" | sql
fi

echo "5/5 Vérification"
sql -t -e "SELECT (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='ecommerce' AND table_type='BASE TABLE') tables,
                  (SELECT COUNT(*) FROM information_schema.routines WHERE routine_schema='ecommerce') routines,
                  (SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema='ecommerce') triggers,
                  (SELECT COUNT(*) FROM information_schema.views WHERE table_schema='ecommerce') vues;"
echo "Migration terminée."
