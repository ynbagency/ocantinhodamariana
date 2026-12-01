#!/usr/bin/env bash
# Starts Chromium inside the cage Wayland compositor (see cantinho-kiosk.service).
set -euo pipefail

FLAGS_FILE="${CANTINHO_KIOSK_FLAGS:-/opt/cantinho/device/kiosk/chromium-flags.conf}"
URL="${CANTINHO_KIOSK_URL:-http://127.0.0.1:8765/}"
PROFILE="${CANTINHO_KIOSK_PROFILE:-/var/lib/cantinho/chromium}"

browser=""
for candidate in chromium-browser chromium; do
  if command -v "$candidate" >/dev/null 2>&1; then browser="$(command -v "$candidate")"; break; fi
done
[ -n "$browser" ] || { echo "Chromium not installed" >&2; exit 1; }

flags=()
if [ -r "$FLAGS_FILE" ]; then
  while IFS= read -r line || [ -n "$line" ]; do
    line="${line%%#*}"; line="${line#"${line%%[![:space:]]*}"}"; line="${line%"${line##*[![:space:]]}"}"
    [ -n "$line" ] && flags+=("$line")
  done < "$FLAGS_FILE"
else
  echo "Flags file $FLAGS_FILE missing; using minimal kiosk flags" >&2
  flags=(--kiosk --ozone-platform=wayland --no-first-run --noerrdialogs --disable-session-crashed-bubble)
fi

mkdir -p "$PROFILE"
# After a power cut Chromium may leave a stale profile lock and an "exited uncleanly" state,
# which would show a restore prompt or refuse to start. Clear both before every launch.
rm -f "$PROFILE/SingletonLock" "$PROFILE/SingletonCookie" "$PROFILE/SingletonSocket"
prefs="$PROFILE/Default/Preferences"
if [ -f "$prefs" ]; then
  sed -i 's/"exited_cleanly":false/"exited_cleanly":true/; s/"exit_type":"[^"]*"/"exit_type":"Normal"/' "$prefs" || true
fi

exec "$browser" --user-data-dir="$PROFILE" "${flags[@]}" "$URL"
