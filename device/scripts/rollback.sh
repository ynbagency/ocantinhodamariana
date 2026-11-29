#!/usr/bin/env bash
# Usage:
#   rollback.sh [ROOT]          activate the previous release and pin it (agent stops auto-updating)
#   rollback.sh --unpin [ROOT]  remove the pin; the agent activates the server's release on next sync
#   rollback.sh --status [ROOT] show current and pinned release
set -euo pipefail

mode=rollback
case "${1:-}" in
  --unpin) mode=unpin; shift ;;
  --status) mode=status; shift ;;
  -h|--help) sed -n '2,6p' "$0"; exit 0 ;;
esac
ROOT=${1:-/var/lib/cantinho}
PIN="$ROOT/pinned-version"

current_name() { [ -L "$ROOT/current" ] && basename "$(readlink -f "$ROOT/current")" || true; }

case "$mode" in
  status)
    echo "current: $(current_name)"
    echo "pinned:  $(cat "$PIN" 2>/dev/null || echo none)"
    exit 0 ;;
  unpin)
    rm -f "$PIN"
    echo "Pin removed. The agent will activate the server's current release on its next sync."
    exit 0 ;;
esac

[ "$(id -u)" -eq 0 ] || { echo "Run as root" >&2; exit 1; }
cur="$(current_name)"
target=""
while read -r _ path; do
  name="$(basename "$path")"
  if [ "$name" != "$cur" ]; then target="$path"; break; fi
done < <(find "$ROOT/releases" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' | sort -nr)
[ -n "$target" ] || { echo "No previous release" >&2; exit 1; }

version="$(basename "$target")"
# Pin first so the agent cannot re-stage the newer release between the swap and the pin.
tmp="$(mktemp "$ROOT/.pin.XXXXXX")"
printf '%s\n' "$version" > "$tmp"
chmod 644 "$tmp"
mv -f "$tmp" "$PIN"
ln -sfn "$target" "$ROOT/.current-rollback"
mv -Tf "$ROOT/.current-rollback" "$ROOT/current"
echo "Rolled back to $version and pinned it."
echo "Run '$0 --unpin' when the server's release is fixed."
