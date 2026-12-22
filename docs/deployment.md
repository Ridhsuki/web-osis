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

| Requirement                                | Repository evidence                                                                          |
| ------------------------------------------ | -------------------------------------------------------------------------------------------- |
| PHP 8.3 or newer                           | `composer.json` requires `php: ^8.3`; CI and local development use PHP 8.4                   |
| Composer 2                                 | `composer.lock` is committed; `composer install --no-dev --optimize-autoloader` is supported |
| MySQL 8.x                                  | `docs/database.md` records MySQL 8.4 as the production target; CI runs MySQL 8.4             |
| SSH shell access                           | Required for the `git pull` and Artisan workflow                                             |
| Writable `storage/` and `bootstrap/cache/` | Laravel runtime requirement                                                                  |
| Node.js                                    | Not required on the server; production assets are committed under `public/build/`            |

Composer platform requirements for production dependencies:

```bash
composer check-platform-reqs --no-dev
```

The current lock file requires these PHP extensions: `ctype`, `date`, `dom`,
`fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`,
`pcre`, `session`, `tokenizer`, and `xmlwriter`. The MySQL driver additionally
requires `pdo_mysql`. Issue #55 also lists `xml`, `curl`, and `intl`; confirm all
of them on the host with `php -m`. Do not assume the provider enables them.

`xmlwriter` is required by the `/sitemap.xml` endpoint, which uses PHP's
`XMLWriter`. It must be enabled in the production PHP runtime. The hosting owner
must verify it using both the actual PHP CLI and the web runtime. Run
`composer check-platform-reqs --no-dev` on the host before deployment is
considered complete. The shared-hosting provider's XMLWriter capability is
unknown until that real-host verification is recorded.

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

`config/database.php` defaults to `utf8mb4` with `utf8mb4_unicode_ci`, which is
verified on MySQL 8.4. Avoiding MySQL 8-only collations such as
`utf8mb4_0900_ai_ci` is a design consideration for the legacy local MariaDB 10.4
environment; it is not proof of verified application compatibility with MariaDB.
MariaDB 10.4 is outside the verified CI matrix. SQLite compatibility must keep
working for local development and CI.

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
SESSION_LIFETIME=30
SESSION_EXPIRE_ON_CLOSE=false
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_PATH=/
SESSION_DOMAIN=null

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
`public/storage` symlink, whose target is `storage/app/public/`. The URL path is
`/storage/...`; `storage/app/public/` is a filesystem path and is not itself a
URL path.

Security boundary:

- Only the contents of Laravel's `public/` directory may be web-accessible.
  `.env`, application source, `vendor/`, and private storage under
  `storage/app/private/` must not be exposed through the web root.
- Uploaded public media is intentionally accessible through `/storage/...`.
- Directory listing must be disabled.
- PHP/CGI execution under the uploaded-media path must be denied.
- Normal uploaded images must still render.

After deployment, create the storage symlink if it does not exist:

```bash
php artisan storage:link
```

Permissions: make only `storage/` and `bootstrap/cache/` writable by the web
server user. Keep `public/build/` readable. Do not make the whole application
directory writable.

`public/.htaccess` sets `Options -MultiViews -Indexes`, which disables directory
indexes, but it does not prove PHP/CGI execution denial on the production web
server. Confirm script-execution denial and image rendering on the host with the
R4 procedure below. Until then, script-execution denial is **not verified**.

## Deployment procedure

Run from the application directory on the server, not from `public/`.

1. Confirm the intended release commit and branch, and record the currently
   deployed commit hash for rollback:

    ```bash
    git fetch origin
    git status --short
    git branch --show-current
    git log -1 --oneline
    git rev-parse HEAD
    ```

    The working tree must be clean (`git status --short` prints nothing). Never
    deploy with local server edits or from an unknown commit. Record the printed
    commit hash as `<previous-commit>`.

2. Take a database backup and an uploads backup before migrating. See Issue
   #57 for the backup procedure.

3. Enable maintenance mode if the release requires it:

    ```bash
    php artisan down --retry=60
    ```

4. Pull the intended commit:

    ```bash
    git pull --ff-only origin main
    ```

    If the pull cannot fast-forward, stop and investigate. Do not create a merge
    commit on the server.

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

9. Verify the deployment state before serving traffic:

    ```bash
    php artisan about
    php artisan migrate:status
    ```

10. Disable maintenance mode:

    ```bash
    php artisan up
    ```

11. Run the smoke checks below.

### If a deployment step fails after maintenance mode is enabled

Stopping a failed deployment, restoring the previous known-good state, and
serving traffic again are separate decisions. Keep maintenance mode enabled and
do not run `php artisan up` until the restored application is verified safe to
serve.

- **Stop the failed deployment.** Do not continue with later steps. Record the
  failed command and its output. Keep `php artisan down --retry=60` active.
- **Restore the previous known-good code and dependencies.** Return to the
  `<previous-commit>` hash recorded before deployment:

    ```bash
    git checkout <previous-commit>
    composer install --no-dev --optimize-autoloader --no-interaction
    php artisan optimize:clear
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    ```

    If a cache command fails, fix the cause before serving. Do not leave partial
    cached configuration in place; run `php artisan optimize:clear` and retry
    after fixing it.

- **Restore database and uploads only when they were changed.** If
  `php artisan migrate --force` started or completed, restore the pre-migration
  database backup from Step 2 (see Issue #57). Prefer the backup over running
  `php artisan migrate:rollback`. If uploads were changed, restore the uploads
  backup. If the failure happened before migration, such as during Composer
  installation, confirm whether the database and uploads changed before
  restoring them.
- **Repair a failed storage link.** Check `ls -l public/storage`. If the symlink
  is missing, broken, or points to the wrong target, remove only the incorrect
  `public/storage` link after confirming it, then run `php artisan storage:link`
  again. Do not delete files under `storage/app/public/`.
- **Verify the restored application before serving it.** Confirm the code is at
  `<previous-commit>`, dependencies are installed for that commit, the database
  and uploads match the restored state, the storage symlink target is correct,
  and caches are rebuilt. Run `php artisan about` and `php artisan migrate:status`.
- **Run `php artisan up` only when the restored application is safe to serve.**
  Then repeat the smoke checks below. If restoration cannot be verified, keep
  maintenance mode enabled and fix or restore again before serving.

## Post-deployment smoke checks

Replace `example.com` with the production domain.

```bash
curl -sS -I https://example.com/
curl -sS -I https://example.com/login
curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/.env
curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/composer.json
curl -sS -o /dev/null -w '%{http_code}\n' https://example.com/storage/
```

Expected: public pages and login return `200`; `.env`, `composer.json`, and
directory listings return `403` or `404`; the page HTML references
`/build/assets/...` and those files load without 404s.

In the browser, verify login, 2FA, CSRF-protected mutations, one image upload,
and the public pages. This browser walkthrough is R5 and must be recorded
against the real host.

## Production checks R2–R5

These checks require the real host and remain **NOT VERIFIED** until executed
there.

| ID  | Procedure                                                                                                                                                                                                                                                                                                                                                             | Evidence to record                                                    |
| --- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| R2  | Inspect the certificate chain and response headers for the production domain: `openssl s_client -connect example.com:443 -servername example.com`, then check `Strict-Transport-Security`. Only add HSTS after confirming the domain, HTTPS behavior, and provider support.                                                                                           | Certificate issuer, validity dates, HTTPS redirect, HSTS header value |
| R3  | Confirm `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, and `SESSION_SAME_SITE=lax` in the hosting environment. Inspect the login response `Set-Cookie` header for `Secure; HttpOnly; SameSite=Lax`. Confirm secrets are stored only in the hosting panel or server `.env`. | `php artisan about`, `php artisan config:show session`, cookie header |
| R4  | Run the storage execution probe below against the live host through `/storage/<filename>`. Confirm a non-image file is not executed, PHP is denied without source disclosure, directory listing is disabled, and a normal uploaded image still renders.                                                                                                               | HTTP status codes, response bodies, probe file removed                |
| R5  | Complete an HTTPS browser walkthrough: public pages, login, 2FA challenge, CSRF-protected admin mutation, image upload, and uploaded image rendering.                                                                                                                                                                                                                 | Date, browser, checklist result                                       |

### R4 storage execution probe (controlled environment)

Only run this against a staging or production host you control. Place a
harmless probe file in `storage/app/public/`, request it through the
web-accessible `/storage/<filename>` symlink path, then remove it:

```bash
probe_name="r4-probe-$(date +%s).php"
printf "%s\n" "<?php echo 'R4_EXECUTED'; ?>" > "storage/app/public/${probe_name}"
curl -sS -i "https://example.com/storage/${probe_name}"
rm -f "storage/app/public/${probe_name}"
test ! -e "storage/app/public/${probe_name}"
```

Expected:

- The response must not return `200` with `R4_EXECUTED` (PHP executed).
- The response must not return the PHP source text.
- `403` or `404` means script execution is denied; record the actual status and
  response body.
- Also request `https://example.com/storage/` and confirm no directory listing
  is returned.
- Upload a normal JPEG, PNG, or WebP image and confirm it renders from
  `https://example.com/storage/osis/...`.
- Confirm the probe file was removed even when a check fails.

Do not mark R2–R5 complete from local testing. Local tests prove application
behavior only.

## Rollback

Use the previous deployed commit hash recorded as `<previous-commit>` before the
failed release. Do not deploy from an unknown commit or a dirty working tree.

1. Confirm the working tree is clean and enable maintenance mode:

    ```bash
    git status --short
    php artisan down --retry=60
    ```

    If `git status --short` prints anything, stop and investigate before
    continuing. Do not stash or discard unknown server changes.

2. Return the code to the previous commit:

    ```bash
    git checkout <previous-commit>
    ```

    This leaves the server on a detached `HEAD` at the previous commit, which is
    expected for a temporary rollback. Do not commit server-side edits on the
    detached checkout. The local `main` branch remains available for the next
    intended release.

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

5. Restore the database only if the release included a migration that changed
   the schema or data, and restore uploads if they changed. Prefer restoring the
   pre-migration backup over running `migrate:rollback`; rollback batches can
   include unrelated migrations.

6. Verify the restored application, then disable maintenance mode only when it
   is safe to serve:

    ```bash
    php artisan about
    php artisan migrate:status
    php artisan up
    ```

    Repeat the smoke checks after `php artisan up`. If verification fails, keep
    maintenance mode enabled and fix or restore again before serving.

7. Return to the intended `main` release only after a fixed release is ready.
   With a clean working tree:

    ```bash
    git checkout main
    git fetch origin
    git pull --ff-only origin main
    ```

    Then follow the normal deployment procedure, using maintenance mode as
    needed. Do not force a checkout or discard local changes to make this work.

## Shared-hosting readiness checklist (Phase 51)

Assessment date: 2026-12-21 against `main` (`4f4383a`) and read-only inspection
of the demo URL `https://osis-smp-bq.ridhsuki.my.id/`. The demo URL is a
demo/test environment and **not** the confirmed production host.

### 1. Repository configuration verified by code inspection

- [x] `composer.json` targets `php: ^8.3` and requires `ext-xmlwriter: *`;
      `composer check-platform-reqs --no-dev` passes locally on PHP 8.4.16.
- [x] `config/database.php` defaults to `utf8mb4` / `utf8mb4_unicode_ci` with
      `strict => true` for `mysql`.
- [x] `config/session.php`, `config/cache.php`, and `config/queue.php` default
      to the `database` driver (no Redis or Supervisor required).
- [x] `config/session.php` supports `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`,
      `SESSION_HTTP_ONLY` (`true`), `SESSION_SAME_SITE` (`lax`), and uses
      `serialization => 'json'`.
- [x] `config/filesystems.php` maps `public` disk to `storage/app/public` and
      `public/storage` symlink.
- [x] `.env.example` documents commented production overrides without real
      secrets.
- [x] `public/build/` assets and `manifest.json` are tracked in Git.

### 2. Demo environment behavior verified through read-only requests

Observed on `https://osis-smp-bq.ridhsuki.my.id/` (demo only — does **not**
satisfy production R2–R5):

- **TLS & HTTP:** Let's Encrypt certificate (`CN=*.ridhsuki.my.id`, issuer
  `Let's Encrypt YE2`, valid `Dec 15 2026` – `Mar 15 2027`), HTTP-to-HTTPS `301`
  redirect, `Server: Apache/2`. `Strict-Transport-Security` (HSTS) header was
  absent; `x-inertia-devtools-*` headers were present.
- **Public routes (`curl`):** `200` on `/`, `/divisi`, `/anggota`, `/berita`,
  `/berita/pelantikan-pengurus-osis-smp-baitul-quran-yogyakarta-masa-bakti-2026-2027`,
  `/galeri`, `/login` (with `X-Robots-Tag: noindex, nofollow` and `Set-Cookie`
  containing `secure; httponly; samesite=lax`), and `/sitemap.xml`.
- **Assets:** Homepage `/build/assets/*` CSS/JS, `/fonts/*` (`InterVariable.woff2`,
  `PlusJakartaSans-Variable.woff2`), and `/storage/osis/homepage/*` image
  returned `200`. Demo build hash (`app-GdpLo6m3.js`) differs from `main`
  (`app-CDU_PkxW.js`).
- **Sensitive paths:** `/.env` (`403`), `/storage/` (`403`),
  `/vendor/autoload.php` (`404`), `/bootstrap/cache/config.php` (`404`),
  `/composer.json` (`404`).
- **WAF / inconclusive checks:** `/robots.txt` via `curl` returned `307`
  redirect to `recaptcha.cloud`; requests with a `Mozilla/5.0` User-Agent
  returned `403`. Live browser console/DOM inspection could not run because
  Chrome `DevToolsActivePort` was unavailable in this environment.

### 3. Hosting configuration requiring control-panel or SSH access

- [ ] Confirm hosting provider, control panel, web server, and document root
      (`public/` vs `public_html` arrangement).
- [ ] Verify PHP version (`>= 8.3`) and required extensions (`php -m` and
      `composer check-platform-reqs --no-dev`, plus `pdo_mysql`, `xmlwriter`,
      `xml`, `curl`, `intl`).
- [ ] Provision production MySQL database and least-privilege user in the panel.
- [ ] Configure untracked production `.env` (`APP_ENV=production`,
      `APP_DEBUG=false`, HTTPS `APP_URL`, generated `APP_KEY`, `DB_*`,
      `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`,
      `SESSION_SAME_SITE=lax`).
- [ ] Set writable permissions on `storage/` and `bootstrap/cache/` only.
- [ ] Run `composer install --no-dev --optimize-autoloader --no-interaction`,
      `php artisan migrate --force`, `php artisan storage:link`, and cache
      commands (`config:cache`, `route:cache`, `view:cache`).

### 4. Production security checks remaining pending

- [ ] **R2:** Actual production TLS certificate, HTTPS redirect, and HSTS
      header verification.
- [ ] **R3:** Live production `.env` values, secret storage, and `Set-Cookie`
      attributes (`Secure; HttpOnly; SameSite=Lax`).
- [ ] **R4:** Live production probe confirming PHP/CGI execution is denied under
      `/storage` and `storage/app/public` while static images render.
- [ ] **R5:** Live HTTPS browser walkthrough (public pages, login, 2FA, CSRF,
      uploads).
