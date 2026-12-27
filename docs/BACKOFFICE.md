# Backoffice access and verification

## Create the first account

Run on the application server:

```bash
php artisan cantinho:create-user owner@example.com --name="Owner name" --admin
```

The command asks for a password twice without echoing it. Passwords must have at least 12 characters. Existing accounts are never overwritten. To create an operator, omit `--admin`.

For local setup, `--generate` creates a random 32-character password and writes the login details under the private local storage disk, in `bootstrap/login-<email-hash>.txt`. The password is never printed by the command and the file is excluded from Git. Open `/entrar` to log in.

The current development database has a provisional administrator `admin@cantinho.local`. It is a local technical account, not an approved restaurant identity or a production bootstrap account. Its credential file is private and ignored.

## Accounts

Admins manage accounts in `/operacao/utilizadores`:
- Invitations expire after 48 hours and work once. The account only exists after the person accepts and chooses a password. The link is emailed and also shown once to the admin.
- Accounts are deactivated, never deleted. Deactivating ends open sessions.
- Nobody can change their own role or access, so one active admin always remains.
- An admin can create a recovery link or switch off two-factor login for someone else.

Everyone has `/operacao/conta`: change password and two-factor login (TOTP, with 8 single-use recovery codes). `/recuperar` emails a 60-minute link and never reveals whether an account exists. Password recovery does not bypass the second step.

If the only admin loses the phone and the codes: `php artisan cantinho:reset-two-factor <email>`.

Roles are still `admin` and `operator`. The manager and support roles in MASTER_SPEC §20 are not implemented.

## Operator navigation

All backoffice pages share navigation and logout: Início, Hoje, Conteúdos, Fotografias, Clientes and Definições. The active destination is marked. On mobile, navigation has two rows and the page has clearance below its content. A skip link and visible keyboard focus are provided.

The dashboard prioritises today's published menu and its edit action. It also shows pending draft/scheduled publication, last publication time, TV contact and publication destinations. Operator alerts use fixed actionable wording; raw error messages, contexts and tokens are not rendered. Recovered TV contact resolves its historical offline alert.

## Previews and search engines

`/operacao/preview/site` shows the real home page with the saved draft. `/robots.txt` only allows indexing when `APP_ENV=production`; any other environment, such as staging, is closed to search engines. `/sitemap.xml` lists the visible pages, sections and dishes.

## Automated browser verification

```bash
npm ci --prefix tests/browser
cd tests/browser
npx playwright install --with-deps chromium
cd ../..
node tests/browser/mobile.cjs
node tests/browser/orders.cjs
```

On Windows the test uses installed Chrome by default. Override `BROWSER_EXECUTABLE` to use another installed Chromium binary. Linux uses Playwright Chromium.

The test creates a separate SQLite database and test-only account, starts an isolated server on port 8011, checks login/navigation/publication/sold-out/logout, and closes the server/browser. It never edits the normal local database. It checks 390×844 and overflow at 320, 768 and 1280 pixels. Screenshots are saved under `storage/framework/testing/browser`, excluded from Git.

This verifies browser behaviour at mobile viewport sizes. A physical smartphone usability review remains useful before launch.
