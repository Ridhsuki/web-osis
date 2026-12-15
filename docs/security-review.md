# Security Review — Issue #43

- **Review date:** 2026-12-15
- **Branch:** `security/hardening-review`
- **Base:** `main` at `9dbbdfd`
- **Scope:** Public website, admin CRUD routes, settings, authentication/2FA, uploads, session/CSRF configuration, dependencies, and repository secrets.
- **Overall result:** No unresolved critical or high findings in reviewed code. Automated security checks pass. Production environment and browser-level verification remain `NOT VERIFIED`, so Issue #43 stays open.

## Findings and dispositions

| ID  | Severity      | Finding                                                                                                                                                                                                                     | Disposition                                                                                                                                                                                                                                                                                                           |
| --- | ------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| F1  | Informational | Frontend has one raw-HTML sink: `resources/js/components/two-factor-setup-modal.tsx` renders the Fortify-generated TOTP QR SVG with `dangerouslySetInnerHTML`.                                                              | Accepted trust boundary. Input is the server-generated SVG from `two-factor.qr-code` (`SvgImageBackEnd`), not user-authored rich text. Regression test verifies the sink uses only `qrCodeSvg`, no other frontend file has unsafe HTML/script sinks, and a payload-like username does not appear in the returned SVG. |
| F2  | Informational | Production cookie, HTTPS, and web-server settings are deployment configuration, not repository defaults. `.env.example` is local-development oriented (`APP_DEBUG=true`, `SESSION_ENCRYPT=false`, no forced secure cookie). | No code change: documented required production values below. Actual deployment environment cannot be inspected from the repository, so status is `NOT VERIFIED`.                                                                                                                                                      |
| F3  | Informational | Authorization model has no roles: every provisioned user can access `/admin` and `/settings`.                                                                                                                               | Accepted application model. No public registration, password reset, or self-service account creation routes exist. Users are provisioned from `SEED_USERS` or local seeding; guest access to every admin/settings mutation is rejected.                                                                               |
| F4  | Informational | Uploaded images are stored in `storage/app/public/osis/...` and exposed through the `public/storage` symlink.                                                                                                               | Safely stored outside the executable public directory, with server-validated raster formats and UUID filenames. Production web server must still deny script execution under `/storage`; deployment check is `NOT VERIFIED`.                                                                                          |
| F5  | Informational | Login throttle normalization depends partly on global `TrimStrings` middleware for surrounding whitespace.                                                                                                                  | Verified HTTP pipeline trims input before Fortify canonicalizes/lowercases it. No application code change required. Added a regression test covering mixed casing and surrounding whitespace.                                                                                                                         |
| F6  | Informational | No dedicated secret scanner (`gitleaks`, `trufflehog`) is installed.                                                                                                                                                        | Path/history scans and pattern scans were run instead; no tracked secrets found. Pattern scanning is a control, not proof against every secret format.                                                                                                                                                                |

No critical, high, or medium findings remain open in the reviewed repository code.

## Review matrix

| Area                              | Evidence reviewed                                                                                                                                                                                                                               | Result                                                                                                                                                                                                                                                                                                                                                                   |
| --------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Mass assignment                   | Model `#[Fillable]` declarations, admin/settings FormRequests, controllers assigning explicit validated fields, `SecurityHardeningTest` cases for user profile, divisions, finance transactions, and homepage slot activation.                  | Protected fields (`id`, timestamps, generated `name_key`, password, 2FA secret/recovery codes, remember token) cannot be overwritten through request input.                                                                                                                                                                                                              |
| Route authorization               | `bootstrap/app.php`, `routes/web.php`, `routes/admin.php`, `routes/settings.php`, existing `AdminRoutesTest`, settings tests.                                                                                                                   | Public routes are GET/read-only. All admin and settings routes require `auth`; guests are redirected to login. No registration or password-reset routes are registered.                                                                                                                                                                                                  |
| XSS / raw HTML                    | Search for `dangerouslySetInnerHTML`, `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `eval`, `new Function`, Blade raw echoes, and Markdown HTML rendering. Existing public/news/gallery tests plus `SecurityHardeningTest`. | User content flows through React props/text nodes and is escaped by React. Only exception is trusted server-generated 2FA QR SVG, constrained by test.                                                                                                                                                                                                                   |
| CSRF                              | `PreventRequestForgery` is in the `web` middleware group; no exclusions configured. Direct middleware test in `SecurityHardeningTest`.                                                                                                          | Missing and mismatched tokens throw `TokenMismatchException`; matching `X-CSRF-TOKEN` header passes. Feature tests bypass CSRF in `testing`, so the direct middleware test is intentional.                                                                                                                                                                               |
| Session authentication            | `config/session.php`, Fortify provider/routes, existing authentication tests.                                                                                                                                                                   | Password hashes are cast with `hashed`; session ID regenerates on login and logout; login and logout clear authentication appropriately; sensitive user attributes are hidden/filtered from Inertia shared props.                                                                                                                                                        |
| Login throttling and error oracle | `FortifyServiceProvider`, Fortify login flow, `AuthenticationTest`.                                                                                                                                                                             | Five attempts/minute per lowercased username plus IP. Casing and trimmed whitespace share the same key. Sixth attempt returns generic throttle message without echoing username; unknown users and wrong passwords return the same generic message. Lockout allows retry after decay.                                                                                    |
| Uploads                           | `ImageUploadRules`, `StoreImage`, `CopyImage`, `DeleteImage`, `ResolveImageUrl`, `MediaDirectory`, `ManagesImageFiles`, `MediaUploadAndValidationTest`.                                                                                         | Accepts only actual raster JPEG/PNG/WebP, max 5 MB, dimensions ≤8192 px, canonical extension detected from bytes, UUID filenames, managed `osis/{entity}` paths. Rejects SVG, GIF, PDF, PHP disguised as JPG, spoofed extensions, data URIs, external URLs, path traversal, and deletion outside managed directories. Rollback cleanup and replacement deletion covered. |
| Dependencies                      | `composer audit --no-interaction`; `npm audit`; `npm audit --omit=dev`.                                                                                                                                                                         | Composer: no security vulnerability advisories. npm: 0 vulnerabilities; production-only audit: 0 vulnerabilities. No dependency upgrades performed.                                                                                                                                                                                                                      |
| Secrets                           | `git ls-files` path scan, `git log --all --name-only` history scan, `.gitignore` check, tracked-file key pattern scan, `.env.example` inspection.                                                                                               | `.env` is ignored and untracked; only `.env.example` appears in tracked/history path scan. No private key, AWS key, GitHub token, or `sk-` token pattern found in tracked files. `SEED_USERS='[]'` in `.env.example`.                                                                                                                                                    |
| Production configuration          | `config/session.php`, `config/app.php`, `config/filesystems.php`, `.env.example`.                                                                                                                                                               | Local defaults are usable over HTTP; production hardening requirements are documented below.                                                                                                                                                                                                                                                                             |

## Required production settings

Set these in the deployment environment, not in committed files. Values are examples; adapt lifetime and database driver to operations requirements.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-production-domain.example

# Generate and store outside version control / in secret manager.
APP_KEY=<random application key from php artisan key:generate>

SESSION_DRIVER=database
SESSION_LIFETIME=30
SESSION_EXPIRE_ON_CLOSE=false
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_PATH=/
SESSION_DOMAIN=null
```

Deployment requirements:

1. Serve over HTTPS only and terminate HTTP at the application or reverse proxy. Enable HSTS at the HTTPS endpoint.
2. Set `APP_DEBUG=false` and `APP_ENV=production`; do not expose Laravel debug pages or stack traces.
3. Keep `APP_KEY`, database credentials, mail credentials, and cloud credentials in deployment secrets. Rotate any credential ever committed or shared accidentally. Never commit `.env` or production `.env` variants.
4. Use a database (or other shared secure store) for sessions in multi-instance deployments. `SESSION_ENCRYPT=true` protects stored session payloads; keep `http_only=true` and `same_site=lax` (or `strict` if it does not break required cross-site links).
5. Configure trusted proxies if TLS terminates before the application, so scheme detection and generated URLs remain correct.
6. Point the web server document root at `public/`, never the repository root, `storage/`, or `vendor/`. Block access to dotfiles and non-public storage.
7. For the `public/storage` symlink, serve uploaded files as static content only. Deny PHP/CGI/script execution and directory listing under `/storage` and `storage/app/public`. Serve only allowed image types.
8. Restrict write permissions on `storage/` and `bootstrap/cache/` to the application user. Back up `storage/app/public/osis` if uploaded media must survive host replacement.
9. Keep login throttling and 2FA password-confirmation features enabled. Ensure web-server/proxy rate limits complement Laravel's login limiter.
10. Run `composer audit` and `npm audit` during release checks; apply security updates through normal dependency review rather than silent major changes.
11. Accept only images. Do not relax upload rules to permit SVG, HTML, PDF, archives, or user-supplied remote URLs.

## Manual checklist

Allowed statuses: `PASS`, `FAIL`, `NOT VERIFIED`, `NOT APPLICABLE`.

| Checklist item                                                                                                          | Status       | Notes                                                                                                                             |
| ----------------------------------------------------------------------------------------------------------------------- | ------------ | --------------------------------------------------------------------------------------------------------------------------------- |
| No secrets are tracked in repository working tree or history paths                                                      | PASS         | Only `.env.example`; `.env` ignored. Pattern scan found no key/token patterns. Dedicated scanner unavailable (see F6).            |
| `.env.example` contains placeholders only                                                                               | PASS         | Empty credentials, empty `SEED_USERS='[]'`, local-development defaults.                                                           |
| Every mutating route is covered by `web` CSRF middleware                                                                | PASS         | CSRF test verifies middleware group and direct rejection/acceptance behavior; route tests verify admin routes use `web` + `auth`. |
| Unauthorized guests cannot access admin or settings mutations                                                           | PASS         | Existing admin inventory and settings guest tests pass.                                                                           |
| Mass assignment protected fields are ignored                                                                            | PASS         | Feature tests cover profile, divisions, finance, homepage slot activation.                                                        |
| Editable content has no application raw-HTML rendering path                                                             | PASS         | Static source check plus XSS payload feature tests; only trusted 2FA QR SVG exception (F1).                                       |
| Upload validation rejects invalid formats, PHP payloads, spoofed extensions, oversized files, and unsafe paths          | PASS         | Focused upload tests pass.                                                                                                        |
| Uploads are stored outside public root under managed UUID paths                                                         | PASS         | `storage/app/public/osis/...` via symlink; no file paths from user input.                                                         |
| Web server denies script execution under storage/public-storage                                                         | NOT VERIFIED | Deployment web-server configuration not present in repository.                                                                    |
| Login errors are generic and throttling works with casing/whitespace variants                                           | PASS         | Existing plus new authentication tests pass.                                                                                      |
| Session regenerates on login/logout and hides sensitive props                                                           | PASS         | Existing auth and settings tests pass.                                                                                            |
| Production cookie/session settings are documented                                                                       | PASS         | See "Required production settings" above.                                                                                         |
| Actual production `SESSION_SECURE_COOKIE=true`, HTTPS/HSTS, debug disabled, and key secrecy                             | NOT VERIFIED | No deployed production environment available for inspection.                                                                      |
| Dependency vulnerability audits                                                                                         | PASS         | Composer and npm audits report no vulnerabilities at review time.                                                                 |
| Browser-level manual walkthrough of login, 2FA, CSRF, upload, and public pages against production-like HTTPS deployment | NOT VERIFIED | Not performed in this review; required before manual sign-off.                                                                    |
| Dedicated secret scanner run                                                                                            | NOT VERIFIED | Tools not installed; path and pattern scans used instead (F6).                                                                    |

## Automated test additions

- `tests/Feature/SecurityHardeningTest.php`: protected-field mass assignment, route-bound homepage activation, direct CSRF middleware rejection/acceptance, XSS payload data preservation, frontend raw-HTML sink scan with constrained 2FA QR trust boundary.
- `tests/Feature/Auth/AuthenticationTest.php`: throttling with mixed casing and surrounding whitespace.
- `tests/Feature/MediaUploadAndValidationTest.php`: disguised PHP script upload rejection in FormRequest and `StoreImage` paths.

## Verification commands

```bash
composer audit --no-interaction
npm audit
npm audit --omit=dev
composer lint:check
composer types:check
npm run check
npm run types:check
npm run build
php artisan migrate --force
php artisan test --compact
```

MySQL 8.4 and file-backed SQLite test suites must both pass before opening the pull request. Record final results in the pull request description. Because production/browser manual checklist items remain `NOT VERIFIED`, reference Issue #43 with `Refs #43`; do not close it from this change.
