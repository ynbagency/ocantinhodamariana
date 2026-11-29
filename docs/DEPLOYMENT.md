# Deployment

Environments: local, staging, production.

CI gates: install → static checks → tests → frontend build → security checks →
staging → smoke tests → manual production approval → deploy → health verification.

Tooling (details in `OPERATIONS_RUNBOOK.md`):

| Step | Script |
|---|---|
| Server prerequisites | `ops/preflight.sh` (runs `cantinho:readiness`) |
| Release archive | `ops/build-release.sh` → `dist/cantinho-<rev>.tar.gz` + `.sha256` |
| Deploy | `ops/deploy.sh` (maintenance, migrate, caches, `queue:restart`, health check) |
| Post-deploy | `ops/smoke.sh https://<host>` |
| Backups | `ops/backup.sh` with `BACKUP_REMOTE` for off-site |
| Restore proof | `ops/restore-test.sh` into an isolated database |
| Web server | `ops/nginx.conf.example` |
| Background services | `ops/systemd/cantinho-worker.service`, `cantinho-scheduler.service` |

Backups must be off-server and restore-tested.
