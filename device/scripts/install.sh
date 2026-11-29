#!/usr/bin/env bash
# Provisions a Raspberry Pi OS Bookworm (Lite recommended) device as a signage appliance.
# Idempotent: safe to re-run to update the agent. Only the device/ tree is installed.
set -euo pipefail
[ "$(id -u)" -eq 0 ] || { echo "Run as root" >&2; exit 1; }

SRC="$(cd "$(dirname "$0")/.." && pwd)"   # the device/ directory of the checkout
APP=/opt/cantinho
DATA=/var/lib/cantinho

# Packages: cage (Wayland kiosk compositor), Chromium, Python 3, curl.
export DEBIAN_FRONTEND=noninteractive
apt-get update -q
apt-get install -y -q --no-install-recommends cage python3 curl
if ! command -v chromium-browser >/dev/null 2>&1 && ! command -v chromium >/dev/null 2>&1; then
  apt-get install -y -q --no-install-recommends chromium-browser || apt-get install -y -q --no-install-recommends chromium
fi

id cantinho >/dev/null 2>&1 || useradd --system --create-home --home-dir /home/cantinho \
  --groups video,audio,render,input --shell /usr/sbin/nologin cantinho
for g in video audio render input; do getent group "$g" >/dev/null && usermod -aG "$g" cantinho; done

install -d -o root -g root -m 755 "$APP" /etc/cantinho
install -d -o cantinho -g cantinho -m 750 "$DATA" "$DATA/releases" "$DATA/chromium"

# Replace only $APP/device; never copy the Laravel app, docs, .env or other repo content.
rm -rf "$APP/device.new"
install -d -m 755 "$APP/device.new"
cp -a "$SRC/agent" "$SRC/kiosk" "$SRC/systemd" "$SRC/scripts" "$SRC/config" "$APP/device.new/"
find "$APP/device.new" -name '__pycache__' -type d -prune -exec rm -rf {} +
rm -rf "$APP/device.new/agent/tests"
chown -R root:root "$APP/device.new"
chmod -R u=rwX,go=rX "$APP/device.new"
chmod 755 "$APP/device.new/kiosk/launch.sh" "$APP/device.new/scripts/"*.sh
rm -rf "$APP/device.old"
[ -d "$APP/device" ] && mv "$APP/device" "$APP/device.old"
mv "$APP/device.new" "$APP/device"
rm -rf "$APP/device.old"

[ -f /etc/cantinho/device.json ] || install -m 600 "$APP/device/config/device.example.json" /etc/cantinho/device.json
chown cantinho:cantinho /etc/cantinho/device.json
chmod 600 /etc/cantinho/device.json

# PAM service used by the kiosk unit (gives cage a logind session on tty1).
cat > /etc/pam.d/cantinho-kiosk <<'PAM'
auth    required pam_unix.so nullok
account required pam_unix.so
session required pam_unix.so
session required pam_systemd.so
PAM

# Hardware watchdog: reboot if systemd itself stops responding (bcm2835 watchdog on Pi).
install -d /etc/systemd/system.conf.d
cat > /etc/systemd/system.conf.d/cantinho-watchdog.conf <<'WD'
[Manager]
RuntimeWatchdogSec=15
RebootWatchdogSec=2min
WD

# Disable kernel console blanking (the kiosk must never go dark).
for cmdline in /boot/firmware/cmdline.txt /boot/cmdline.txt; do
  if [ -f "$cmdline" ]; then
    grep -q 'consoleblank=0' "$cmdline" || sed -i '1 s/$/ consoleblank=0/' "$cmdline"
    break
  fi
done

# A desktop display manager would fight cage for the screen.
for dm in lightdm gdm3 sddm; do
  if systemctl is-enabled "$dm.service" >/dev/null 2>&1; then
    echo "Disabling $dm.service (the kiosk runs cage directly on tty1)"
    systemctl disable "$dm.service"
  fi
done

for unit in cantinho-agent.service cantinho-kiosk.service cantinho-healthcheck.service cantinho-healthcheck.timer; do
  install -m 644 "$APP/device/systemd/$unit" /etc/systemd/system/
done
systemctl daemon-reload
systemctl set-default graphical.target
systemctl enable cantinho-agent.service cantinho-kiosk.service cantinho-healthcheck.timer

echo "Installed. Put the device JSON printed by 'php artisan cantinho:create-screen <name>'"
echo "into /etc/cantinho/device.json (mode 600, owner cantinho), then reboot."
