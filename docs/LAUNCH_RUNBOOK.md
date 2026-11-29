# Launch runbook

## T-3 days
Freeze structural code except defects. Run `ops/backup.sh` (with `BACKUP_REMOTE`) and
`ops/restore-test.sh`; record RPO/RTO. Run `ops/preflight.sh` / `cantinho:readiness`.
Commission Pi/TV (`cantinho:create-screen`, `device/scripts/install.sh`, `commission-check.sh`),
perform power/network/browser-crash failure tests and start 72-hour soak.

## T-1
Proofread dishes, prices, phone, address, hours and legal/privacy copy.
Verify Meta only if credentials/permissions are approved. Train operator on the eight daily actions.

## Launch
Deploy with `ops/deploy.sh`, then `ops/smoke.sh https://<host>`.
Publish today's menu, verify public site, local TV version and heartbeat (device not pinned).
Check queue, scheduler, disk and backup status. Technical support keeps incident channel open.

## T+1 / T+7
Review incidents, stale content, operator friction and signage timing. Do not change loyalty economics
from analytics without restaurant approval.
