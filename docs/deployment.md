# Shared hosting deployment preparation

This document records the repository-side production preparation for Issue
[#55](https://github.com/Ridhsuki/web-osis/issues/55). It covers the shared
hosting constraints known at preparation time:

- Laravel 13 application rendered with Inertia.
- Shared hosting with SSH access and Composer.
- No Node.js on the server.
- MySQL as the production database.
- Manual deployment over SSH using `git pull`.
- No Docker, orchestration, Redis, or Supervisor.

The full operator runbook is tracked separately in Issue
[#56](https://github.com/Ridhsuki/web-osis/issues/56). Backup and restore
procedures are tracked in Issue
[#57](https://github.com/Ridhsuki/web-osis/issues/57).

> Status: repository-side preparation only. The production checks R2–R5 in
> Issue #55 require the real host and are **not verified** by this document.

## Hosting prerequisites

Values that the hosting provider must confirm are marked as unknown. Do not
guess them in deployment notes.

| Requirement | Repository evidence |
| --- | --- |
| PHP 8.3 or newer | `composer.json` requires `php: ^8.3`; CI and local development use PHP 8.4 |
| Composer 2 | `composer.lock` is committed; `composer install --no-dev --optimize-autoloader` is supported |
| MySQL 8.x | `docs/database.md` records MySQL 8.4 as the production target; CI runs MySQL 8.4 |
| SSH shell access | Required for the `git pull` and Artisan workflow |
| Writable `storage/` and `bootstrap/cache/` | Laravel runtime requirement |
| Node.js | Not required on the server; production assets are committed under `public/build/` |

Composer platform requirements for production dependencies:

```bash
composer check-platform-reqs --no-dev
```

The current lock file requires these PHP extensions: `ctype`, `date`, `dom`,
`fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`,
`pcre`, `session`, and `tokenizer`. The MySQL driver additionally requires
`pdo_mysql`. Issue #55 also lists `xml`, `curl`, and `intl`; confirm all of them
on the host with `php -m`. Do not assume the provider enables them.

Unknown until the owner provides hosting details:

- Hosting provider and control panel type.
- PHP version and enabled extensions.
- MySQL server version, database name, and least-privilege user.
- Allowed document-root configuration.
- Web server type (Apache, LiteSpeed, or Nginx) and configuration permissions.
- SSL/TLS provisioning method.
- Available disk quota and filesystem permissions.

## Database

Production uses MySQL with the portable defaults already configured:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=web_osis
DB_USERNAME=
DB_PASSWORD=
```

`config/database.php` defaults to `utf8mb4` with `utf8mb4_unicode_ci`, which
works on MySQL 8.x and MariaDB 10.4. Do not switch to MySQL 8-only collations
such as `utf8mb4_0900_ai_ci`; SQLite compatibility must keep working for local
development and CI.

Create the database and a least-privilege user through the hosting panel.
Store the credentials only in the hosting environment. Never commit them, and
never paste them into issues, documentation, or logs.

## Environment configuration

Copy the values from `.env.example` into the production environment and override
them there. The real `.env` file stays untracked.

Required production values:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-production-domain.example
APP_KEY=<generated on the server with php artisan key:generate --show>
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=<provider host>
DB_PORT=3306
DB_DATABASE=<provider database>
DB_USERNAME=<provider user>
DB_PASSWORD=<provider password>

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Notes:

- Generate `APP_KEY` on the server or locally with
  `php artisan key:generate --show`, then store it only in the hosting
  environment. Never commit or rotate it casually; existing encrypted sessions
  and encrypted values depend on it.
- The application sends no mail and defines no queued jobs or scheduled tasks,
  so no SMTP account, queue worker, or cron entry is required for the current
  feature set. `MAIL_MAILER=log` is acceptable. Re-check this if mail,
  notifications, or scheduled commands are added later.
- `php artisan config:cache` bakes environment values into the cached config.
  Rebuild the cache after changing any environment value.
- `SEED_USERS` is only needed for initial administrator provisioning. Remove it
  after seeding and rebuild the config cache. See `docs/database.md`.
- Demo seeding always refuses to run when `APP_ENV=production`.

## Frontend build policy

Production assets are tracked in Git under `public/build/`. Keep this policy:

- Build locally with `npm ci && npm run build`, then commit the refreshed
  `public/build/` output.
- Keep build-only changes in a separate commit from application source changes.
- Do not run `npm install` or `npm run build` on the production server.
- Do not delete or ignore `public/build/`; the server serves the committed
  manifest and assets.
- Do not deploy while `public/hot` exists; that file is local-only and is
  ignored by Git.

## Document root

Preferred arrangement: point the domain document root at the Laravel `public/`
directory. This keeps `.env`, `vendor/`, `storage/`, `app/`, `config/`,
`database/`, and `routes/` outside the web root.

If the provider forces a `public_html` document root, choose an arrangement that
still keeps the application files private, for example a separate application
directory with only the contents of `public/` exposed. Do not copy the whole
application into `public_html`, and do not move `.env` or `storage/` there.
Confirm the actual web server type and configuration permissions with the owner
before choosing a fallback. No Apache or Nginx configuration is committed here
because the production web server is still unknown.

`public/.htaccess` contains the standard Laravel front-controller rules and
disables directory indexes. It does not prove script-execution denial for
uploaded files; that is production check R4.

## Storage and uploads

Uploads use Laravel's `public` disk and are stored under
`storage/app/public/osis/{entity}/`. The web server reaches them through the
`public/storage` symlink.

After deployment:

```bash
php artisan storage:link
```

Permissions: make only `storage/` and `bootstrap/cache/` writable by the web
server user. Keep `public/build/` readable. Do not make the whole application
directory writable.

Uploaded files must be served as static images only. Confirm on the host that
PHP/CGI execution under `/storage` and `storage/app/public` is denied. That
check is R4 and remains **not verified** until the host exists.

## Deployment procedure

Run from the application directory on the server, not from `public/`.

1. Confirm the intended release commit and branch:

   ```bash
   git fetch origin
   git status
   git log -1 --oneline
   ```

   The working tree must be clean. Never deploy with local server edits.

2. Take a database backup and an uploads backup before migrating. See Issue
   #57 for the backup procedure.

3. Enable maintenance mode if the release requires it:

   ```bash
   php artisan down --retry=60
   ```

4. Pull the intended commit:

   ```bash
   git pull origin main
   ```

5. Install production dependencies:

   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

6. Run migrations with the production safeguard:

   ```bash
   php artisan migrate --force
   ```

7. Create the storage link if it does not exist:

   ```bash
   php artisan storage:link
   ```

8. Rebuild Laravel caches:

   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

   If any command fails on the host, stop and inspect the error. Do not leave a
   partially cached configuration in place; run `php artisan optimize:clear`
   and retry after fixing the cause.

9. Disable maintenance mode:

   ```bash
   php artisan up
   ```

10. Verify the deployment:

    ```bash
    php artisan about
    php artisan migrate:status
    ```

    Then run the smoke checks below.

## Post-deployment smoke checks

Replace `example.com` with the production domain.

```bash
curl -sS -I https://example.com/
curl -sS -I https://example.com/admin/login
curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/.env
curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/storage/
```

Expected: public pages and admin login return `200`; `.env` and directory
listings return `403` or `404`; the page HTML references
`/build/assets/...` and those files load without 404s.

In the browser, verify login, 2FA, CSRF-protected mutations, one image upload,
and the public pages. This browser walkthrough is R5 and must be recorded
against the real host.

## Production checks R2–R5

These checks require the real host and remain **NOT VERIFIED** until executed
there.

| ID | Procedure | Evidence to record |
| --- | --- | --- |
| R2 | Inspect the certificate chain and response headers for the production domain: `openssl s_client -connect example.com:443 -servername example.com`, then check `Strict-Transport-Security`. Only add HSTS after confirming the domain, HTTPS behavior, and provider support. | Certificate issuer, validity dates, HTTPS redirect, HSTS header value |
| R3 | Confirm `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, and `SESSION_SAME_SITE=lax` in the hosting environment. Inspect the login response `Set-Cookie` header for `Secure; HttpOnly; SameSite=Lax`. Confirm secrets are stored only in the hosting panel or server `.env`. | `php artisan about`, `php artisan config:show session`, cookie header |
| R4 | Request a non-image file under `/storage/` and a PHP file under `storage/app/public/`, then confirm the web server refuses execution and does not return source code. Confirm a normal uploaded image still renders. | HTTP status codes and response bodies |
| R5 | Complete an HTTPS browser walkthrough: public pages, login, 2FA challenge, CSRF-protected admin mutation, image upload, and uploaded image rendering. | Date, browser, checklist result |

Do not mark R2–R5 complete from local testing. Local tests prove application
behavior only.

## Rollback

Keep the previous deployed commit hash before pulling.

1. Enable maintenance mode:

   ```bash
   php artisan down --retry=60
   ```

2. Return the code to the previous commit:

   ```bash
   git checkout <previous-commit>
   ```

   Use a detached checkout for the rollback. Return to `main` only after the
   next verified release.

3. Reinstall dependencies for that commit:

   ```bash
   composer install --no-dev --optimize-autoloader --no-interaction
   ```

4. Clear and rebuild caches:

   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

5. Restore the database only if the release included a migration that must be
   reverted. Prefer restoring the pre-migration backup over running
   `migrate:rollback` blindly; rollback batches can include unrelated
   migrations.

6. Disable maintenance mode and repeat the smoke checks:

   ```bash
   php artisan up
   ```
