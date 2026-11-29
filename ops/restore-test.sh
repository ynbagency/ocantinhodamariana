#!/usr/bin/env bash
# Restores a database backup into an ISOLATED database and checks it.
#   RESTORE_DATABASE  target database name (required; must differ from DB_DATABASE and is
#                     dropped and recreated by this script)
#   DB_DATABASE       production database name (used only to refuse targeting it)
#   DB_USERNAME, DB_PASSWORD, DB_HOST, DB_PORT  account allowed to create/drop RESTORE_DATABASE
#   BACKUP_DIR        where to find the latest db-*.sql.gz when no file is given
# Usage: restore-test.sh [db-YYYYmmdd-HHMMSS.sql.gz]
set -euo pipefail
umask 077

: "${RESTORE_DATABASE:?Set RESTORE_DATABASE to an isolated database name}" "${DB_USERNAME:?}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/cantinho}"
[[ "$RESTORE_DATABASE" =~ ^[A-Za-z0-9_]+$ ]] || { echo "RESTORE_DATABASE must be [A-Za-z0-9_]+" >&2; exit 2; }
if [ "$RESTORE_DATABASE" = "${DB_DATABASE:-}" ]; then
  echo "Refusing: RESTORE_DATABASE equals the production DB_DATABASE" >&2; exit 2
fi
case "$RESTORE_DATABASE" in *restore*|*test*|*verify*) ;; *)
  echo "Refusing: RESTORE_DATABASE must contain 'restore', 'test' or 'verify' to prove it is disposable" >&2; exit 2 ;;
esac

file="${1:-$(ls -1t "$BACKUP_DIR"/db-*.sql.gz 2>/dev/null | head -1 || true)}"
test -n "$file" && test -s "$file" || { echo "No backup found" >&2; exit 2; }
gzip -t "$file"

creds="$(mktemp)"; trap 'rm -f "$creds"' EXIT
{
  echo "[client]"; echo "user=$DB_USERNAME"
  [ -n "${DB_PASSWORD:-}" ] && echo "password=$DB_PASSWORD"
  echo "host=${DB_HOST:-127.0.0.1}"; echo "port=${DB_PORT:-3306}"
} > "$creds"
sql() { mysql --defaults-extra-file="$creds" --batch --skip-column-names "$@"; }

started=$(date +%s)
sql -e "DROP DATABASE IF EXISTS \`$RESTORE_DATABASE\`; CREATE DATABASE \`$RESTORE_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
zcat "$file" | sql "$RESTORE_DATABASE"
elapsed=$(( $(date +%s) - started ))

fail=0
for t in users daily_menus publications media_assets menu_items restaurant_settings; do
  if n=$(sql "$RESTORE_DATABASE" -e "SELECT COUNT(*) FROM \`$t\`" 2>/dev/null); then
    echo "[OK] $t: $n rows"
  else
    echo "[FAIL] $t missing"; fail=1
  fi
done
admins=$(sql "$RESTORE_DATABASE" -e "SELECT COUNT(*) FROM users WHERE role='admin'" 2>/dev/null || echo 0)
[ "$admins" -gt 0 ] && echo "[OK] admin accounts: $admins" || { echo "[FAIL] no admin account in backup"; fail=1; }

backup_epoch=$(stat -c %Y "$file")
age_min=$(( ($(date +%s) - backup_epoch) / 60 ))
echo "Backup: $(basename "$file")"
echo "Observed RPO (age of latest backup): ${age_min} min"
echo "Observed restore time (RTO, database only): ${elapsed} s"
echo "Record these figures in the acceptance evidence; drop $RESTORE_DATABASE when done."
exit "$fail"
