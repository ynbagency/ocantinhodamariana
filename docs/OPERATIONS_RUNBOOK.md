# Operations runbook

## Runtime
Web: Nginx + PHP-FPM (reference vhost: `ops/nginx.conf.example`). Queue worker and scheduler are
supervised by the hardened systemd units in `ops/systemd/`. `GET /health` checks application/database
reachability.

Nginx reference highlights: HTTP→HTTPS redirect, only `/index.php` is executed, `client_max_body_size 13m`
(uploads are 12 MB), rate limits on `/entrar` and `/api/signage/`, gzip and static caching. The two
`limit_req_zone` lines go in the `http {}` context.

## Deploy
Deploy to staging first. Back up before production migration. Build an archive with
`ops/build-release.sh` (from committed HEAD, production Composer deps, no tests/docs/device/PDFs), unpack
it, then run `ops/deploy.sh` from the application root. It reads `APP_URL` from `.env` if not exported,
enables maintenance mode, installs locked dependencies, migrates, rebuilds caches, runs
`queue:restart` (the worker restarts gracefully), reopens traffic and checks `/health`. If a step fails
it brings the site back up; if the final health check fails it exits non-zero with instructions.

Then run `ops/smoke.sh https://<host>`: public pages, `/entrar`, `/operacao` → login redirect, signage API
rejecting anonymous requests.

## Backups
`ops/backup.sh` (cron, e.g. hourly/daily) writes `db-*.sql.gz`, `media-*.tar.gz` (public and private
storage) and a checksum file, with `umask 077` and DB credentials in a temporary option file. Set
`BACKUP_REMOTE` to an rsync-over-SSH destination for the off-site copy; without it the script warns and
exits 3, because a backup on the same server does not count.

- `ops/verify-backup.sh <db-file>` — archive and checksum integrity only.
- `ops/restore-test.sh` — restores the latest dump into an isolated database (`RESTORE_DATABASE`, must
  differ from `DB_DATABASE` and contain `restore`/`test`/`verify`), checks key table counts and an admin
  account, and prints observed RPO and restore time. Mandatory before launch and after backup changes.
- Media restore: `tar -C <app root> -xzf media-*.tar.gz`.

## Signage devices
Provision with `php artisan cantinho:create-screen "<name>"` and `device/scripts/install.sh`; see
`RASPBERRY_PI.md`. Rollback on a device pins the release until `rollback.sh --unpin`.

## Alert classes
Critical: screen offline, app health, backup/restore failure.
Warning: repeated social publishing failure, stale content, queue failure, device pinned to an old release.
Restaurant operator sees business-actionable states; technical details stay with support.

## Meta
Core publication never waits for Meta. Provider jobs retry independently. No real
Graph API publication is claimed until account permissions and tokens are supplied.
