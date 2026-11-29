#!/usr/bin/env bash
# Database + media backup. Configuration comes from the environment:
#   DB_DATABASE, DB_USERNAME (required), DB_PASSWORD, DB_HOST (default 127.0.0.1), DB_PORT (3306)
#   APP_ROOT          application root (default: parent of this script)
#   BACKUP_DIR        local destination (default /var/backups/cantinho)
#   BACKUP_RETENTION_DAYS  local retention (default 14)
#   BACKUP_REMOTE     optional rsync destination for the off-site copy, e.g.
#                     backup@offsite.example:/srv/backups/cantinho/ (SSH key auth, no password)
# Without BACKUP_REMOTE the backup is NOT off-site; the script says so and exits 3.
set -euo pipefail
umask 077

: "${DB_DATABASE:?}" "${DB_USERNAME:?}"
APP_ROOT="${APP_ROOT:-$(cd "$(dirname "$0")/.." && pwd)}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/cantinho}"
mkdir -p "$BACKUP_DIR"
stamp=$(date +%Y%m%d-%H%M%S)

# Credentials go in a private temporary option file, never on the command line (visible in ps).
creds="$(mktemp)"
trap 'rm -f "$creds" "$BACKUP_DIR/.db-$stamp.partial" "$BACKUP_DIR/.media-$stamp.partial"' EXIT
{
  echo "[client]"
  echo "user=$DB_USERNAME"
  [ -n "${DB_PASSWORD:-}" ] && echo "password=$DB_PASSWORD"
  echo "host=${DB_HOST:-127.0.0.1}"
  echo "port=${DB_PORT:-3306}"
} > "$creds"

db="db-$stamp.sql.gz"
mysqldump --defaults-extra-file="$creds" --single-transaction --quick --routines --triggers \
  --no-tablespaces "$DB_DATABASE" | gzip > "$BACKUP_DIR/.db-$stamp.partial"
mv "$BACKUP_DIR/.db-$stamp.partial" "$BACKUP_DIR/$db"

# Media: public derivatives/originals and private storage (signage blobs, private originals).
media="media-$stamp.tar.gz"
paths=()
for p in storage/app/public storage/app/private; do [ -d "$APP_ROOT/$p" ] && paths+=("$p"); done
if [ ${#paths[@]} -gt 0 ]; then
  tar -C "$APP_ROOT" --exclude='*/bootstrap/login-*.txt' -czf "$BACKUP_DIR/.media-$stamp.partial" "${paths[@]}"
  mv "$BACKUP_DIR/.media-$stamp.partial" "$BACKUP_DIR/$media"
else
  echo "WARNING: no media directories found under $APP_ROOT/storage/app" >&2
  media=""
fi

(cd "$BACKUP_DIR" && sha256sum "$db" ${media:+"$media"} > "checksums-$stamp.sha256")

find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'db-*.sql.gz' -o -name 'media-*.tar.gz' -o -name 'checksums-*.sha256' \) \
  -mtime +"${BACKUP_RETENTION_DAYS:-14}" -delete

echo "Backup created: $db ${media:+$media}"

if [ -n "${BACKUP_REMOTE:-}" ]; then
  rsync -a --partial --chmod=F600 "$BACKUP_DIR/$db" ${media:+"$BACKUP_DIR/$media"} "$BACKUP_DIR/checksums-$stamp.sha256" "$BACKUP_REMOTE"
  echo "Off-site copy sent to $BACKUP_REMOTE"
else
  echo "WARNING: BACKUP_REMOTE not set; this backup exists only on this server." >&2
  exit 3
fi
