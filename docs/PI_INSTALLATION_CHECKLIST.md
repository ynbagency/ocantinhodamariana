# Raspberry Pi field checklist

## Before installation
- High Endurance microSD or USB SSD installed.
- Official PSU and ventilated case.
- Raspberry Pi OS Bookworm Lite 64-bit flashed; timezone Europe/Lisbon.
- Hostname labelled physically.
- Device JSON generated with `php artisan cantinho:create-screen "<name>"` (unique ID and token; never clone tokens).

## Installation
- `sudo device/scripts/install.sh` completed without errors.
- `/etc/cantinho/device.json` contains the generated JSON, mode 600, owner `cantinho`; `server_url` is `https://`.
- Rebooted.
- `sudo device/scripts/commission-check.sh` reports no `[FAIL]` (agent, kiosk, health timer, watchdog, cage, Chromium).
- Local `/health` and `/version` OK; backoffice dashboard shows the TV as online.
- First content release fully cached (`/health` shows a version).
- SSH keys only; password login disabled where remote support is enabled.

## Mandatory physical tests (record date, tester, result)
- Network-loss test: unplug network for 30 minutes; content continues; sync and heartbeat recover after reconnect.
- Hard power-cycle test passed at least three times; kiosk returns with no prompt or click.
- Browser crash: `sudo pkill -f chromium`; kiosk returns within ~5 s.
- Agent crash: `sudo systemctl kill cantinho-agent`; restarts; content unaffected.
- Watchdog: confirm `RuntimeWatchdogSec` is active (`systemctl show -p RuntimeWatchdogUSec`).
- Rollback: `rollback.sh` then `--status` shows the pin; `--unpin` resumes updates.
- TV restores power and HDMI input after mains return; no overscan; sleep/screensaver disabled.
- 72-hour soak test.

## Handover
- Remote support path documented.
- Device/token recovery procedure stored with technical support.
