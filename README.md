# OSIS SMP Baitul Quran Yogyakarta

Web application for the OSIS organization of SMP Baitul Quran Yogyakarta. It combines
a public information website for students and visitors with an authenticated
administration panel for managing organizational content.

The public site publishes the organization's profile, divisions, member directory,
news, and photo gallery. The admin panel manages the same content, homepage media
slots, and the internal Dana OSIS ledger. The interface and editorial content are in
Indonesian (`APP_LOCALE=id`, `Asia/Jakarta`), while code, database, and API
identifiers are in English.

## Demo

**Demo / Test Environment:** <https://osis-smp-bq.ridhsuki.my.id/>

This deployment is provided for demonstration and testing purposes. It is not the
confirmed production environment.

## Features

### Public website

- Homepage with organizational statistics, pillars, divisions, featured members,
  latest news, and gallery previews.
- Division overview with grouped member listings.
- Member directory with division and gender filters, name search, and pagination.
- News listing and article detail pages with related articles.
- Photo gallery with an accessible lightbox and keyboard navigation.
- Global navbar search across divisions, members, and news.
- Per-page metadata, canonical URLs, Open Graph tags, `sitemap.xml`, and `robots.txt`.
- Responsive layouts with reduced-motion support and accessible navigation.

### Administration

- Authenticated admin dashboard with content statistics and latest activity.
- CRUD management for divisions, members, news articles, gallery items, and pillars.
- Homepage media library with active hero and banner slot selection.
- Dana OSIS finance ledger with income/expense categories and summary totals.
- Administrator profile, password, and security settings.

### Security and quality

- Session authentication through Laravel Fortify, with no public registration.
- Optional TOTP two-factor authentication with recovery codes and password
  confirmation.
- Authorization boundaries on all admin routes and CSRF protection on mutating
  requests.
- Validated raster image uploads with MIME and dimension checks, plus image
  optimization when GD is available.
- Pest feature and unit tests, frontend component tests, static analysis, formatting
  checks, and GitHub Actions CI.

## Technology stack

| Area            | Technology                                                                 |
| --------------- | -------------------------------------------------------------------------- |
| Backend         | PHP 8.3+ (CI and local development use PHP 8.4), Laravel 13.46             |
| Frontend        | Inertia.js 3 (`inertia-laravel` 3.8, `@inertiajs/react` 3), React 19        |
| Language        | TypeScript 5.9                                                             |
| Styling         | Tailwind CSS 4.3 with Radix UI primitives                                  |
| Build tooling   | Vite Plus 1.8 (Vite 8 core), npm                                           |
| Authentication  | Laravel Fortify 1.45 (session auth, optional TOTP 2FA)                     |
| Routing helpers | Laravel Wayfinder 0.1                                                      |
| Database        | MySQL 8.4 (production target and CI), SQLite (local development and CI)    |
| Testing and QA  | Pest 5, Vitest via `vp test`, PHPStan/Larastan 3, Laravel Pint             |

## Requirements

- PHP 8.3 or newer with the `ctype`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`,
  `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `session`, `tokenizer`, and
  `xmlwriter` extensions. MySQL connections also require `pdo_mysql`. The GD
  extension is optional and enables upload optimization.
- Composer 2.
- MySQL 8.4, or SQLite for local development and testing.
- Node.js with npm for frontend development and builds. CI uses Node.js 22.
- Writable `storage/` and `bootstrap/cache/` directories.

## Getting started

1. Clone the repository and install PHP dependencies.

    ```bash
    git clone https://github.com/Ridhsuki/web-osis.git
    cd web-osis
    composer install
    ```

2. Create the environment file and application key.

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

    Do not overwrite an existing `.env` file. Adjust values in your local copy only.

3. Configure the database.

    For MySQL, create a database (the default name is `web_osis`) and set
    `DB_USERNAME` and `DB_PASSWORD` in `.env`. For SQLite, create the database file
    and switch the connection:

    ```bash
    touch database/database.sqlite
    ```

    ```dotenv
    DB_CONNECTION=sqlite
    DB_DATABASE=database/database.sqlite
    ```

4. Run migrations and link public storage.

    ```bash
    php artisan migrate
    php artisan storage:link
    ```

5. Install frontend dependencies.

    ```bash
    npm install
    ```

6. Optional: provision an administrator account by setting `SEED_USERS` in `.env`
    as a JSON array, then run:

    ```bash
    php artisan db:seed
    ```

    Demo content seeds automatically in `local` and `development` environments.
    Set `SEED_DEMO=false` to disable it. Never commit real credentials.

7. Start the development services.

    ```bash
    composer dev
    ```

    This runs the Laravel development server, queue listener, log viewer, and Vite
    dev server together. You can also run `php artisan serve` and `npm run dev` in
    separate terminals.

8. Build frontend assets for production when needed.

    ```bash
    npm run build
    ```

## Useful development commands

### Development services

```bash
composer dev        # Laravel server, queue, logs, and Vite
npm run dev         # Vite dev server only
php artisan serve   # Laravel development server only
```

### Build

```bash
npm run build
```

### Tests

```bash
php artisan test --compact
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test --compact
npx vp test         # Vitest frontend component tests
composer test       # Pint check, PHPStan, and Pest
composer ci:check   # Frontend checks, TypeScript, and Pest
```

The default Pest database is MySQL (`web_osis_test`), matching `phpunit.xml` and the
MySQL CI job. Use the SQLite override for a database-independent run.

### Code quality

```bash
npm run check        # Frontend format and lint checks
npm run check:fix    # Apply frontend formatting and lint fixes
npm run types:check  # TypeScript type checking
composer lint        # Format PHP with Pint
composer lint:check  # Verify PHP formatting
composer types:check # Run PHPStan
```

## Database compatibility

| Database      | Project usage                                                    |
| ------------- | ---------------------------------------------------------------- |
| MySQL 8.4     | Intended production target and CI-tested                         |
| SQLite        | Local development and CI compatibility                           |
| MariaDB 10.4  | Unverified legacy local-development reference                    |

MariaDB 10.4 is not part of the verified CI matrix and is not a production support
commitment. Production database runtime verification has not been performed and
remains owner-managed.

## Documentation

- [Application configuration and architecture](docs/application.md)
- [Database setup and schema](docs/database.md)
- [Public website behavior](docs/public-site.md)
- [Deployment preparation and runbook](docs/deployment.md)
- [Security review and controls](docs/security-review.md)
- [Accessibility evidence and remaining checks](docs/accessibility-review.md)
- [Performance and Lighthouse findings](docs/performance-review.md)
- [SEO and SSR architecture decisions](docs/seo-ssr-decision.md)

## Deployment

Shared-hosting preparation, environment settings, and the deployment runbook are
documented in [docs/deployment.md](docs/deployment.md). Production assets are
committed under `public/build/`; follow the documented build policy. Production
runtime checks have not been performed and remain owner-managed.

## Security

- Never commit `.env` files or real credentials.
- Use [`.env.example`](.env.example) as the configuration template.
- Keep production secrets outside version control.
- Review the [security review](docs/security-review.md) and
  [deployment documentation](docs/deployment.md) before deploying.
