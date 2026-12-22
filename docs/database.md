# Database configuration

OSIS uses Laravel's standard database connections. The active engine is selected with
environment variables only; switching between MySQL and SQLite requires no source changes.

## Development (MySQL / MariaDB)

`.env.example` defaults to the `mysql` connection (`DB_CONNECTION=mysql`,
`DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=web_osis`,
`DB_CHARSET=utf8mb4`, `DB_COLLATION=utf8mb4_unicode_ci`).

Copy `.env.example` to `.env` and configure `DB_USERNAME` and `DB_PASSWORD` in your
local `.env` file. Do not commit real credentials. Then run:

```bash
php artisan migrate
```

The owner's local LAMP/XAMPP server is MariaDB 10.4.32. It is not MySQL 8.4 and is
not part of the verified CI matrix:

- Use `utf8mb4` with a portable collation such as `utf8mb4_unicode_ci`.
- Do not use MySQL 8-only collations such as `utf8mb4_0900_ai_ci`.
- Do not use MySQL 8-only JSON functions, DDL, or query syntax.
- CI and the production deployment target MySQL 8.4. MariaDB 10.4 is an unverified
  legacy local-development reference, not a production target and not a
  CI-verified compatibility claim. Production database runtime verification is
  owner-managed and has not been performed.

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
`foreign_key_constraints` option (`DB_FOREIGN_KEYS`, default `true`), which causes
Laravel's SQLite connector to issue `PRAGMA foreign_keys = ON` for every connection.

## Domain schema & models

The application defines eight portable domain tables alongside Laravel's authentication
and infrastructure tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`).
All domain tables run from a single migration set on the verified database targets:
MySQL 8.4 (CI and production target) and SQLite (local development and CI
compatibility). MariaDB 10.4 is an unverified legacy local reference, not a
CI-verified target. The schema avoids engine-specific column types (`ENUM`, `JSON`),
generated columns, database `CHECK` constraints, and prefix indexes.

### Tables and relationships

| Table                  | Model                           | Purpose & key columns                                                                                                                      | Relationships                     |
| ---------------------- | ------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | --------------------------------- |
| `divisions`            | `App\Models\Division`           | OSIS divisions (`name` display value, `name_key` unique normalized key, `sort_order`)                                                      | `hasMany(Member::class)`          |
| `members`              | `App\Models\Member`             | OSIS members (`division_id`, `name`, `gender`, nullable `photo_path`, `vision_mission`)                                                    | `belongsTo(Division::class)`      |
| `news_articles`        | `App\Models\NewsArticle`        | News articles (`title`, `slug` unique, `content` longText, nullable `image_path`, `published_date` date)                                   | —                                 |
| `gallery_items`        | `App\Models\GalleryItem`        | Gallery photos (`title`, required `image_path`, `description`)                                                                             | —                                 |
| `pillars`              | `App\Models\Pillar`             | Organizational pillars (`title`, `description`, nullable `avatar_path`, `sort_order`)                                                      | —                                 |
| `homepage_media`       | `App\Models\HomepageMedia`      | Homepage media library (`title`, `position`, required `image_path`)                                                                        | `hasMany(HomepageSlot::class)`    |
| `homepage_slots`       | `App\Models\HomepageSlot`       | Active homepage slots (`slot` unique, nullable `homepage_media_id`)                                                                        | `belongsTo(HomepageMedia::class)` |
| `finance_transactions` | `App\Models\FinanceTransaction` | Internal finance ledger (`transaction_date` date, `transaction_type`, `category`, `description`, `amount` unsignedBigInteger whole Rupiah) | —                                 |

All internal code, database, migration, enum, and API identifiers use English. User-facing content, labels, validation messages, and editorial data use the application's configured locale, currently Indonesian (including stored division names, member bios, news articles, gallery captions, finance categories, and public URL paths such as `/berita/{slug}`).

### Foreign-key deletion rules

- `members.division_id` → `divisions.id` uses `ON DELETE RESTRICT` (`restrictOnDelete()`). A division that still has members cannot be deleted.
- `homepage_slots.homepage_media_id` → `homepage_media.id` is nullable and uses `ON DELETE SET NULL` (`nullOnDelete()`). Deleting a library item clears any slot referencing it without deleting the slot row, and the same media item may fill both `hero` and `banner` slots.

### Enum storage convention

Fixed-vocabulary fields are stored in `string(20)` (`VARCHAR(20)`) columns and cast to PHP string-backed enums with English cases/values and Indonesian `label()` output:

- `members.gender` → `App\Enums\Gender` (`male` → `Ikhwan`, `female` → `Akhwat`)
- `homepage_media.position` and `homepage_slots.slot` → `App\Enums\HomepagePosition` (`hero` → `Hero Utama`, `banner` → `Banner Pengenalan`)
- `finance_transactions.transaction_type` → `App\Enums\TransactionType` (`income` → `Pemasukan`, `expense` → `Pengeluaran`)

Eloquent backed-enum casts and Laravel `Rule::enum(...)` validation reject invalid values at the application layer. Finance category names are Indonesian data configured in `config/osis.php` and validated per transaction type by `App\Rules\FinanceCategory`; see `docs/application.md`.

### Charset, collation, and normalization

- MySQL connections use `utf8mb4` with `utf8mb4_unicode_ci`. Avoid `utf8mb4_0900_*` collations, which the unverified legacy MariaDB 10.4 local server does not support.
- Indexed `string` columns stay at or below 191 characters (`divisions.name`, `divisions.name_key`, `news_articles.slug`, `members.name`, `finance_transactions.category`) so composite and unique indexes remain within InnoDB index key limits on MySQL 8.4 and on the unverified legacy MariaDB 10.4 local server.
- Uniqueness semantics do not depend on database collation because every unique string column is normalized at the application layer before persistence:
    - `User` trims and lowercases `username` and `email` (storing blank emails as `null`) in model mutators, `ProfileUpdateRequest`, and `UserSeeder`, backed by unique database indexes.
    - `NewsArticle` uses `App\Concerns\GeneratesUniqueSlug` to transliterate Indonesian titles and generate deterministic collision-safe slugs (`-2`, `-3`, ...) on create when no explicit slug is supplied, keeps existing slugs stable on update unless explicitly regenerated, normalizes `slug` to lowercase/trimmed on assignment, and binds `/berita/{slug}` routes by `slug`, backed by a unique index.
    - `Division` preserves trimmed user-entered casing in `name` while storing a separate non-fillable, hidden `name_key` column (`string(191)`) with a unique index. `Division::normalizeNameKey()` derives `name_key` deterministically via `Str::lower(trim($name))` on assignment and inside a `saving` model hook whenever `name` is set or updated. Because `name_key` is always lowercase and trimmed, SQLite (`BINARY` comparison) and MySQL 8.4 (`utf8mb4_unicode_ci`) enforce identical case-insensitive uniqueness without relying on database collation, generated columns, or functional indexes, while keeping the display value in `name` untouched.
    - `HomepageSlot` enforces lowercase enum values (`hero`, `banner`) with a unique index on `slot`.

### Indexes and query paths

- `divisions`: `unique(name_key)` for engine-independent, case-insensitive duplicate prevention; `index(sort_order, id)` for ordered division listings on Beranda, Divisi, Anggota filters, and admin management.
- `members`: `index(division_id, gender)` for division-grouped listings and combined directory filters; `index(gender)` for gender filtering and summary counts; `index(name)` for member sorting and name lookup.
- `news_articles`: `unique(slug)` for `/berita/{slug}` article lookup; `index(published_date, id)` for newest-first listing and pagination.
- `gallery_items`: `index(created_at, id)` for newest-first gallery pagination and homepage previews.
- `pillars`: `index(sort_order, id)` for ordered pillar rendering on Beranda and admin management.
- `homepage_media`: `index(position, created_at)` for slot-filtered media library grids.
- `homepage_slots`: `unique(slot)` for active slot lookup; `index(homepage_media_id)` for foreign-key lookups across SQLite and MySQL.
- `finance_transactions`: `index(transaction_date, id)` for newest-first ledger listings; `index(transaction_type, transaction_date, id)` for type filtering and SQL aggregates; `index(category)` for category filtering.

### Homepage media slots

- `homepage_slots` holds exactly two structural rows keyed `hero` and `banner`. The
  `slot` column is unique, so the database rejects a duplicate slot row on the
  verified targets MySQL 8.4 and SQLite (and is designed to do the same on the
  unverified legacy MariaDB 10.4 local server). `homepage_media_id` stays non-unique on purpose: one media
  item may fill both slots.
- `HomepageSlotSeeder` ensures both structural rows exist in every environment,
  including production, because `DatabaseSeeder` always calls it. It uses
  `firstOrCreate`, so reruns create no duplicates and never overwrite an existing
  active selection.
- Demo selections are only attached when `DemoContentSeeder::shouldSeed()` permits
  demo content. Production (and `SEED_DEMO=false`) yields both slots with
  `homepage_media_id = NULL`, while demo media files stay behind the demo guard.
- `App\Actions\Homepage\ActivateMediaSlot` activates a persisted `HomepageMedia`
  record for one slot inside `DB::transaction()`. It preserves the other slot, is
  idempotent, and skips the write when the same media is already active.
- `App\Actions\Homepage\ResolveActiveHomepageMedia` returns public payloads for both
  slots with exactly `title`, `image_url`, and `is_placeholder`. Empty slots, missing
  slot rows, and media whose file no longer exists resolve to the local
  `/images/image-placeholder.svg` asset, never an external URL or internal storage path.
- Deleting active media relies on `nullOnDelete()`: both slot rows remain, the
  references become `NULL`, and the resolver returns the placeholder. The existing
  `ManagesImageFiles`/`DeleteImage` cleanup still removes the stored file after commit.
- Admin activation routes, controllers, and UI are intentionally outside this layer
  (GitHub Issue #38, planning ID `OSIS-37`).

### Deferred behavior

Finance category validation and SQL summary actions are intentionally deferred to
GitHub Issue #23 and are not part of the base schema layer.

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

## Initial user seeding

`php artisan db:seed` provisions users from the `SEED_USERS` environment variable. The
standard `DatabaseSeeder` invokes `UserSeeder`, and no custom Artisan account commands
are required. `UserSeeder` reads only `config('seeding.users')`; `config/seeding.php`
reads the environment variable.

### Format

`SEED_USERS` is a JSON array of objects:

```dotenv
SEED_USERS='[{"name":"Admin OSIS","username":"osisadmin","email":null,"password":"synthetic-admin-password-123"},{"name":"User OSIS","username":"userosis","email":"user@example.com","password":"synthetic-user-password-456"}]'
```

Required fields:

- `username`: 3-50 lowercase letters, numbers, dots, underscores, or hyphens
  (`^[a-z0-9._-]+$`). Usernames are normalized to lowercase.
- `password`: must satisfy the application password policy.

Optional fields:

- `name`: defaults to the normalized username when omitted, null, or blank.
- `email`: nullable. A non-empty address is normalized to lowercase and must be unique.
  An empty string is stored as `NULL`.

`SEED_USERS='[]'` is the safe placeholder for checked-in examples. Keep real
credentials only in the untracked local/server environment or a secret-injection
mechanism. Never commit them.

### Passwords and special characters

Wrap the JSON in single quotes so the shell and dotenv loader keep it intact. Inside
the JSON, escape special characters as normal JSON:

- Double quote in a password: `\"`
- Backslash in a password: `\\`
- Single quote in a password: `\u0027` (this prevents the quote from terminating the
  outer single-quoted dotenv value)
- Dollar signs are safe inside the outer single quotes and are not expanded.

Use a password manager or generator to create the initial passwords.

### Running the seeder

```bash
php artisan db:seed
# or, on a fresh database:
php artisan migrate --seed
```

Seeding validates the complete configured list before writing. A malformed JSON value
or an invalid entry fails with a clear non-sensitive error and leaves no partial users.
Usernames and emails are normalized, passwords are hashed, and a failure does not print
credentials.

Re-running the seeder is idempotent. Existing usernames are left untouched, including
their name, email, password, and two-factor settings. Missing users are created.

### Configuration caching

Configuration caching captures environment values at cache-build time. Set
`SEED_USERS` before running `config:cache`, or seed before rebuilding the cache:

```bash
# Option 1: cache with credentials, seed, then remove credentials later
php artisan config:cache
php artisan db:seed

# Option 2: seed first, then rebuild the cache without seed credentials
php artisan db:seed
php artisan config:cache
```

If `SEED_USERS` changes after the cache is built, rebuild the cache before seeding
again. Malformed JSON does not break unrelated Artisan commands; the error is raised
when the seeder runs.

### Provisioning a fresh deployment

1. Set `SEED_USERS` in the server environment with the initial accounts.
2. Ensure the application key and database are configured.
3. Run `php artisan migrate --seed` (or `php artisan migrate` then `php artisan db:seed`).
4. Verify the accounts can log in.
5. Remove `SEED_USERS` from the environment and run `php artisan config:cache` again.
6. If an account must be provisioned later on an empty database, temporarily re-supply
   the value and repeat the seeding step.

Do not leave plaintext seed credentials in persistent production configuration after
initial provisioning.

## Demo content seeding

`DatabaseSeeder` conditionally calls `DemoContentSeeder` after `UserSeeder` to populate
prototype-equivalent Indonesian sample data for local development:

- **Counts seeded**: 4 divisions (`DivisionSeeder`), 8 members (`MemberSeeder`), 5 news
  articles (`NewsArticleSeeder`), 6 gallery items (`GalleryItemSeeder`), 3 pillars
  (`PillarSeeder`), 2 homepage media items (`HomepageMediaSeeder`), demo selections for
  the 2 structural homepage slots (`HomepageSlotSeeder`), and 5 finance transactions
  (`FinanceTransactionSeeder`, totaling 4,950,000 income, 2,875,000 expense, and
  2,075,000 balance).
- **Local demo media**: Bundled raster JPEG placeholders in `database/seeders/assets/`
  are copied into the `public` disk under `osis/{entity}/...` during seeding so all demo
  images resolve locally without external network access.
- **No accounts**: `DemoContentSeeder` and the per-entity seeders never create user or
  administrator accounts.
- **Environment guard**: `DemoContentSeeder::shouldSeed()` allows seeding automatically
  only in `local` and `development` environments, honors an explicit `SEED_DEMO` flag
  (`config('seeding.demo')`) in non-production environments, and always refuses to seed
  when `app()->isProduction()` is true. All demo seeders are idempotent.
- **Structural homepage slots**: `DatabaseSeeder` always runs `HomepageSlotSeeder`, so
  `php artisan db:seed` in production creates the two required `hero` and `banner` slot
  rows with `homepage_media_id = NULL`. The demo guard only controls attaching demo
  media selections and copying demo media files.

Model factories for all eight domain models (`DivisionFactory`, `MemberFactory`,
`NewsArticleFactory`, `GalleryItemFactory`, `PillarFactory`, `HomepageMediaFactory`,
`HomepageSlotFactory`, and `FinanceTransactionFactory`) live in `database/factories/`.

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
