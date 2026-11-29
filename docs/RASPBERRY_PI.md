# Raspberry Pi Appliance

> **Status:** the units and scripts below are syntax-checked and unit-tested on a workstation.
> They have **not yet been validated on a physical Raspberry Pi / TV**. Gate 3 (power, network,
> browser-crash and watchdog tests) and the 72-hour soak remain mandatory before launch.

## Target
Raspberry Pi 4/5, Raspberry Pi OS **Bookworm Lite** 64-bit (no desktop). The kiosk does not need a
desktop session: it runs the `cage` Wayland kiosk compositor directly on tty1.

## Boot contract
Power → OS → `cantinho-agent` (local cache + HTTP on 127.0.0.1:8765) → `cantinho-kiosk`
(cage + Chromium on tty1) → last-known-good content → background sync.

WAN connectivity never blocks kiosk startup: Chromium only talks to the local agent.

## Components
| Path on device | Purpose |
|---|---|
| `/opt/cantinho/device/agent` | Python stdlib agent: manifest sync, SHA-256 checks, atomic symlink activation |
| `/opt/cantinho/device/kiosk/launch.sh` | Starts Chromium with flags from `chromium-flags.conf`, clears stale profile locks after power loss |
| `/etc/cantinho/device.json` | Device identity and token (mode 600, owner `cantinho`) |
| `/var/lib/cantinho/releases`, `current` | Cached releases; `current` is a symlink swapped atomically |
| `/var/lib/cantinho/pinned-version` | Present only after a manual rollback (see below) |
| `/var/lib/cantinho/chromium` | Chromium profile |

Only the `device/` tree is installed on the Pi; the Laravel application, docs and any `.env` are never copied.

## Provisioning
1. On the server: `php artisan cantinho:create-screen "TV sala"` prints the device JSON
   (`server_url`, `device_id`, `device_token`) **once**. Store it in the support vault.
2. On the Pi (as root, from a checkout or copied `device/` folder): `device/scripts/install.sh`.
   It installs `cage`, Chromium, Python 3 and curl; creates the `cantinho` system user; installs and
   enables the agent, kiosk and health-check timer; enables the hardware watchdog; disables console
   blanking and any desktop display manager.
3. Write the JSON to `/etc/cantinho/device.json` (keep mode 600, owner `cantinho`) and reboot.
4. Run `device/scripts/commission-check.sh`, then the manual tests in `PI_INSTALLATION_CHECKLIST.md`.

`server_url` must be `https://` (plain `http` is accepted only for `localhost`), because the bearer
token is sent with every request. The agent refuses to start with the example placeholder token.

## Recovery layers
- **Agent crash:** `Restart=always` (3 s).
- **Agent hung but running:** `cantinho-healthcheck.timer` polls `/health` every minute and restarts
  the agent after 3 consecutive failures.
- **Chromium crash:** cage exits with its only client; `cantinho-kiosk.service` restarts it (3 s).
- **Power loss:** `launch.sh` clears Chromium's stale lock and "exited uncleanly" state, so no restore prompt.
- **System hang:** systemd `RuntimeWatchdogSec=15` feeds the Pi hardware watchdog; a stuck kernel/systemd reboots.
- **Bad release:** the agent validates every checksum in a staging directory before swapping `current`;
  a failed download leaves the previous release active.

## Rollback
`rollback.sh` activates the previous cached release **and pins it**, so the agent does not re-download
the newer one on the next sync. The pin is reported in `/health` and in every heartbeat (`pinned_version`).

```bash
sudo /opt/cantinho/device/scripts/rollback.sh            # roll back and pin
sudo /opt/cantinho/device/scripts/rollback.sh --status
sudo /opt/cantinho/device/scripts/rollback.sh --unpin    # resume automatic updates
```

## Hardening
The agent unit runs with `ProtectSystem=strict` and may only write `/var/lib/cantinho`; no capabilities,
private `/tmp` and devices, restricted address families. No public SSH port; keys only; unique device
credentials; no uncontrolled distribution upgrades. Prefer high-endurance SD or USB SSD.

## Known open items
- Read-only/overlay root filesystem is not configured yet.
- Token rotation: create a new screen token on the server (`cantinho:create-screen` for the same screen,
  once supported), update `device.json`, restart the agent. Never clone tokens between devices.
- TV CEC/auto-power behaviour depends on the TV model and must be tested physically.
