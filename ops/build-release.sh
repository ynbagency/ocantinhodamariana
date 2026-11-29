#!/usr/bin/env bash
# Builds a deterministic server release archive from the committed HEAD (never the working tree),
# with production-only Composer dependencies installed in a temporary staging copy.
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"; out="${1:-$root/dist}"; mkdir -p "$out"
rev="$(git -C "$root" rev-parse --short HEAD)"
name="cantinho-$rev.tar.gz"

stage="$(mktemp -d)"; trap 'rm -rf "$stage"' EXIT
git -C "$root" archive --format=tar HEAD | tar -C "$stage" -xf -

# Not part of the server runtime.
rm -rf "$stage/tests/browser" "$stage/.agents" "$stage/docs" "$stage/device" "$stage/.github" "$stage/node_modules"
find "$stage" -name '*.pdf' -not -path '*/vendor/*' -delete
rm -f "$stage/.env"

(cd "$stage" && composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts)

tar -C "$stage" --sort=name --owner=0 --group=0 --numeric-owner \
  --mtime="$(git -C "$root" log -1 --format=%cI)" -czf "$out/$name" .
(cd "$out" && sha256sum "$name" > "$name.sha256")
echo "$out/$name"
