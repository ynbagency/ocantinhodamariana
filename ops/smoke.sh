#!/usr/bin/env bash
set -euo pipefail
base="${1:?Usage: smoke.sh https://host}"; base="${base%/}"
fail=0
ok(){ echo "[OK] $*"; }
ko(){ echo "[FAIL] $*"; fail=1; }

health="$(curl -fsS --max-time 10 "$base/health" || true)"
if printf '%s' "$health" | php -r '$j=json_decode(stream_get_contents(STDIN),true); exit(($j["ok"]??false)===true?0:1);' 2>/dev/null \
   || printf '%s' "$health" | grep -Eq '"ok"[[:space:]]*:[[:space:]]*true'; then ok "/health"; else ko "/health ($health)"; fi

for p in / /hoje /menu /contactos /takeaway /entrar; do
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$base$p")"
  [ "$code" = 200 ] && ok "$p 200" || ko "$p returned $code"
done

code="$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' --max-time 10 "$base/operacao")"
case "$code" in 302\ */entrar) ok "/operacao redirects to login" ;; *) ko "/operacao should redirect to /entrar, got: $code" ;; esac

code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 "$base/api/signage/manifest/smoke-test")"
case "$code" in 401|403) ok "signage API rejects anonymous ($code)" ;; *) ko "signage API anonymous returned $code" ;; esac

[ "$fail" -eq 0 ] && echo "[OK] smoke checks" || echo "[FAIL] smoke checks"
exit "$fail"
