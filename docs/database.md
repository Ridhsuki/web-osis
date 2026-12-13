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
`foreign_key_constraints` option (`DB_FOREIGN_KEYS`, default `true`), which causes
Laravel's SQLite connector to issue `PRAGMA foreign_keys = ON` for every connection.

## Domain schema & models

The application defines eight portable domain tables alongside Laravel's authentication
and infrastructure tables (`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`).
All domain tables run from a single migration set across MySQL 8.4, MariaDB 10.4, and
SQLite without engine-specific column types (`ENUM`, `JSON`), generated columns, database
`CHECK` constraints, or prefix indexes.

### Tables and relationships

| Table           | Model                     | Purpose & key columns                                                                                                  | Relationships                                        |
| --------------- | ------------------------- | ---------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------- |
| `divisi`        | `App\Models\Divisi`       | OSIS divisions (`nama_divisi` unique, `urutan`)                                                                        | `hasMany(Anggota::class, 'divisi_id')`               |
| `anggota`       | `App\Models\Anggota`      | OSIS members (`divisi_id`, `nama`, `jenis_kelamin`, nullable `foto`, `visi_misi`)                                      | `belongsTo(Divisi::class, 'divisi_id')`              |
| `berita`        | `App\Models\Berita`       | News articles (`judul`, `slug` unique, `isi` longText, nullable `gambar`, `tanggal` date)                              | —                                                    |
| `galeri`        | `App\Models\Galeri`       | Gallery photos (`judul`, required `foto`, `keterangan`)                                                                | —                                                    |
| `pilar`         | `App\Models\Pilar`        | Organizational pillars (`title`, `deskripsi`, nullable `avatar`, `urutan`)                                             | —                                                    |
| `beranda_media` | `App\Models\BerandaMedia` | Homepage media library (`judul`, `posisi`, required `foto`)                                                            | `hasMany(BerandaSlot::class, 'beranda_media_id')`    |
| `beranda_slots` | `App\Models\BerandaSlot`  | Active homepage slots (`slot` unique, nullable `beranda_media_id`)                                                     | `belongsTo(BerandaMedia::class, 'beranda_media_id')` |
| `dana_osis`     | `App\Models\DanaOsis`     | Internal finance ledger (`tanggal` date, `jenis`, `kategori`, `keterangan`, `nominal` unsignedBigInteger whole Rupiah) | —                                                    |

Note: `pilar.deskripsi` is used instead of the SQL keyword `desc` for portable queries.

### Foreign-key deletion rules

- `anggota.divisi_id` → `divisi.id` uses `ON DELETE RESTRICT` (`restrictOnDelete()`). A division that still has members cannot be deleted.
- `beranda_slots.beranda_media_id` → `beranda_media.id` is nullable and uses `ON DELETE SET NULL` (`nullOnDelete()`). Deleting a library item clears any slot referencing it without deleting the slot row, and the same media item may fill both `hero` and `banner` slots.

### Enum storage convention

Fixed-vocabulary fields are stored in `string(20)` (`VARCHAR(20)`) columns and cast to PHP string-backed enums in Eloquent:

- `anggota.jenis_kelamin` → `App\Enums\JenisKelamin` (`ikhwan`, `akhwat`)
- `beranda_media.posisi` and `beranda_slots.slot` → `App\Enums\PosisiBeranda` (`hero`, `banner`)
- `dana_osis.jenis` → `App\Enums\JenisTransaksi` (`pemasukan`, `pengeluaran`)

Eloquent backed-enum casts and Laravel `Rule::enum(...)` validation reject invalid values at the application layer.

### Charset, collation, and normalization

- MySQL and MariaDB connections use `utf8mb4` with `utf8mb4_unicode_ci` (never `utf8mb4_0900_*`, which MariaDB 10.4 does not support).
- Indexed `string` columns stay at or below 191 characters (`divisi.nama_divisi`, `berita.slug`, `anggota.nama`, `dana_osis.kategori`) so composite and unique indexes remain within InnoDB index key limits across MariaDB 10.4 and MySQL 8.4.
- Uniqueness semantics do not depend on database collation:
    - `User` trims and lowercases `username` and `email` (storing blank emails as `null`) in model mutators, `ProfileUpdateRequest`, and `UserSeeder`, backed by unique database indexes.
    - `Berita` normalizes `slug` to lowercase/trimmed on assignment, backed by a unique index.
    - `Divisi` trims `nama_divisi` on assignment, backed by a unique index.
    - `BerandaSlot` enforces lowercase enum values (`hero`, `banner`) with a unique index on `slot`.

### Indexes and query paths

- `divisi`: `unique(nama_divisi)` for duplicate prevention; `index(urutan, id)` for ordered division listings on Beranda, Divisi, Anggota filters, and admin management.
- `anggota`: `index(divisi_id, jenis_kelamin)` for division-grouped listings and combined directory filters; `index(jenis_kelamin)` for gender filtering and summary counts; `index(nama)` for member sorting and name lookup.
- `berita`: `unique(slug)` for `/berita/{slug}` article lookup; `index(tanggal, id)` for newest-first listing and pagination.
- `galeri`: `index(created_at, id)` for newest-first gallery pagination and homepage previews.
- `pilar`: `index(urutan, id)` for ordered pillar rendering on Beranda and admin management.
- `beranda_media`: `index(posisi, created_at)` for slot-filtered media library grids.
- `beranda_slots`: `unique(slot)` for active slot lookup; `index(beranda_media_id)` for foreign-key lookups across SQLite and MySQL.
- `dana_osis`: `index(tanggal, id)` for newest-first ledger listings; `index(jenis, tanggal, id)` for type filtering and SQL aggregates; `index(kategori)` for category filtering.

### Deferred behavior

Media upload actions, demo factories/seeders, automatic news slug generation/route binding, homepage slot activation/fallbacks, and finance category validation/SQL summary actions are intentionally deferred to subsequent tasks and are not part of the base schema layer.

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
