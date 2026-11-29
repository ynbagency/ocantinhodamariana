#!/usr/bin/env bash
# Run by cantinho-healthcheck.timer. Restarts the agent after N consecutive failed /health checks.
# Exit 0 when healthy; non-zero when unhealthy (visible in `systemctl status cantinho-healthcheck`).
set -euo pipefail

URL="${CANTINHO_HEALTH_URL:-http://127.0.0.1:8765/health}"
MAX_FAILURES="${CANTINHO_HEALTH_MAX_FAILURES:-3}"
COUNTER="${CANTINHO_HEALTH_COUNTER:-/run/cantinho-health-failures}"

if curl --fail --silent --max-time 3 "$URL" | grep -q '"ok": *true'; then
  rm -f "$COUNTER"
  exit 0
fi

failures=$(( $(cat "$COUNTER" 2>/dev/null || echo 0) + 1 ))
echo "$failures" > "$COUNTER"
echo "Agent health check failed ($failures/$MAX_FAILURES)" >&2

if [ "$failures" -ge "$MAX_FAILURES" ] && command -v systemctl >/dev/null 2>&1; then
  echo "Restarting cantinho-agent.service" >&2
  systemctl restart cantinho-agent.service || true
  rm -f "$COUNTER"
fi
exit 1
