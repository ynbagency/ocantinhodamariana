#!/usr/bin/env bash
# Archive integrity only. For a real restore test use ops/restore-test.sh.
set -euo pipefail
file="${1:-}"
test -n "$file" && test -s "$file" || { echo "Usage: $0 db-YYYYmmdd-HHMMSS.sql.gz"; exit 2; }
gzip -t "$file"
zcat "$file" | grep -m1 -E '^(-- MySQL dump|-- MariaDB dump|CREATE TABLE|INSERT INTO)' >/dev/null
sums="$(dirname "$file")/checksums-$(basename "$file" | sed -E 's/^db-(.*)\.sql\.gz$/\1/').sha256"
if [ -f "$sums" ]; then (cd "$(dirname "$file")" && sha256sum --check --quiet "$(basename "$sums")"); echo "Checksums: OK"; fi
media="$(dirname "$file")/$(basename "$file" | sed -E 's/^db-/media-/; s/\.sql\.gz$/.tar.gz/')"
if [ -f "$media" ]; then tar -tzf "$media" >/dev/null; echo "Media archive integrity: OK"; else echo "WARNING: no matching media archive"; fi
echo "Backup archive integrity: OK"
echo "NOTE: this is not a restore test. Run ops/restore-test.sh before launch."
