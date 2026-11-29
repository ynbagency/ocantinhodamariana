#!/usr/bin/env bash
set -euo pipefail
fail=0
check(){ if "$@" >/dev/null 2>&1; then echo "[OK] $*"; else echo "[FAIL] $*"; fail=1; fi; }
check systemctl is-enabled cantinho-agent.service
check systemctl is-enabled cantinho-kiosk.service
check systemctl is-enabled cantinho-healthcheck.timer
check systemctl is-active cantinho-agent.service
check systemctl is-active cantinho-kiosk.service
check curl -fsS http://127.0.0.1:8765/health
check curl -fsS http://127.0.0.1:8765/version
check test -f /etc/systemd/system.conf.d/cantinho-watchdog.conf
command -v cage >/dev/null 2>&1 || { echo "[FAIL] cage"; fail=1; }
command -v chromium >/dev/null 2>&1 || command -v chromium-browser >/dev/null 2>&1 || { echo "[FAIL] Chromium"; fail=1; }
if grep -q REPLACE_ /etc/cantinho/device.json 2>/dev/null; then echo "[FAIL] device.json still has the placeholder token"; fail=1; fi
[ ! -f /var/lib/cantinho/pinned-version ] || echo "[WARN] device is pinned to $(cat /var/lib/cantinho/pinned-version) (rollback.sh --unpin)"
df -h /
echo "Manual mandatory: unplug network; confirm cached content remains."
echo "Manual mandatory: hard power-cycle (3x); confirm kiosk returns without interaction."
echo "Manual mandatory: pkill chromium; confirm kiosk returns within ~5 s."
exit "$fail"
