# Database configuration

OSIS uses Laravel's standard database connections. The active engine is selected with
environment variables only; switching between MySQL and SQLite requires no source changes.

## Development (MySQL / MariaDB)

`.env.example` defaults to the `mysql` connection:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=web_osis
DB_USERNAME=
DB_PASSWORD=
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

Fill in `DB_USERNAME` and `DB_PASSWORD` locally, then run:

```bash
php artisan migrate
```

The owner's local LAMP/XAMPP server is MariaDB 10.4.32. It is not MySQL 8.4:

- Use `utf8mb4` with a portable collation such as `utf8mb4_unicode_ci`.
- Do not use MySQL 8-only collations such as `utf8mb4_0900_ai_ci`.
- Do not use MySQL 8-only JSON functions, DDL, or query syntax.
- CI and production target MySQL 8.4. MariaDB 10.4 is a local-development
  convenience, not a production target.

The owner starts and stops XAMPP manually. Laravel never starts, stops, or
reconfigures the database service.

## SQLite

Set only the connection and path:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
```

A path relative to the project root also works when commands run from the project
root: `DB_DATABASE=database/database.sqlite`.

Create the file if it does not exist:

```bash
touch database/database.sqlite
php artisan migrate
```

SQLite foreign keys are enabled through Laravel's
`foreign_key_constraints` option (`DB_FOREIGN_KEYS`, default `true`).

## Tests

`phpunit.xml` defaults to MySQL on the dedicated `web_osis_test` database:

```dotenv
DB_CONNECTION=mysql
DB_DATABASE=web_osis_test
```

`DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` come from `.env`. The test
database is created and migrated by `RefreshDatabase`; never point tests at a
development or production database.

Run the SQLite compatibility pass without editing files:

```bash
DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan test
```

## CI

`.github/workflows/tests.yml` runs:

- MySQL 8.4 integration tests through a GitHub Actions MySQL service.
- SQLite compatibility tests with an in-memory database.
- Pint, PHPStan, frontend checks, TypeScript checks, and the production build.

Docker is not required locally.

## PHP runtime

Laravel 13 requires PHP 8.3 or newer. Use the system PHP CLI (8.4.x) for Composer,
Artisan, and tests. XAMPP bundles PHP 8.2.12, which cannot run Laravel 13. Serving
Laravel through XAMPP's Apache/PHP runtime is out of scope and needs a separate
development-server decision.
