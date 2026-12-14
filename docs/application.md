# Application branding, locale, and timezone

## Branding

The application name is configured via `APP_NAME` in `.env` (defaulting to
`OSIS SMP Baitul Quran Yogyakarta` in `config/app.php` and `.env.example`):

- Backend Blade templates, notifications, and emails read `config('app.name')`.
- `HandleInertiaRequests` shares `name` (`config('app.name')`) to all Inertia pages.
- Vite exposes `VITE_APP_NAME="${APP_NAME}"` to the React frontend (`resources/js/app.tsx`),
  which appends it as the browser title suffix (`<Page Title> - OSIS SMP Baitul Quran Yogyakarta`)
  and uses it for default page metadata (`description` and `application-name`).

## Locale

`.env.example` and `config/app.php` default to Indonesian with English fallback:

```dotenv
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID
```

- `APP_LOCALE=id` drives `<html lang="id">` and Laravel's translator (`lang/id/auth.php`,
  `lang/id/validation.php`).
- `APP_FALLBACK_LOCALE=en` provides English fallback for translation keys not defined in `lang/id/`.
- `APP_FAKER_LOCALE=id_ID` configures Indonesian seed/factory data via Faker.

## Timezone

`config/app.php` reads `APP_TIMEZONE` with `Asia/Jakarta` as its default:

```dotenv
APP_TIMEZONE=Asia/Jakarta
```

Avoid hardcoding timezone conversions in controllers, models, or frontend components;
override `APP_TIMEZONE` in `.env` if a different deployment timezone is required.

## Deployment considerations

- `php artisan config:cache` bakes `APP_NAME`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`,
  `APP_FAKER_LOCALE`, `APP_TIMEZONE`, and `APP_URL` into the cached configuration.
  Rebuild the config cache after changing any of these environment variables.
- Vite inlines `VITE_APP_NAME` at build time (`npm run build`). Rebuild frontend assets
  if `APP_NAME` or `VITE_APP_NAME` changes.
- Run `php artisan storage:link` on each environment so `public/storage` points to
  `storage/app/public`, and ensure the web server user can write to `storage/app/public`.
- On shared hosting or zero-downtime releases, keep `storage/app/public` on persistent
  storage outside ephemeral release directories so uploaded media survives deployments.

## Media storage and image uploads

Image uploads are upload-only (no external image URLs or base64 data URIs) and use
Laravel's `public` disk (`storage/app/public`, served via `/storage`):

- **Directory convention**: `App\Actions\Media\StoreImage` saves validated uploads under
  `osis/{entity}/{uuid}.{ext}` using `App\Enums\MediaDirectory` (`members`, `news`,
  `gallery`, `pillars`, `homepage`). Models persist only the relative storage path in
  `Member.photo_path`, `NewsArticle.image_path`, `GalleryItem.image_path`,
  `Pillar.avatar_path`, and `HomepageMedia.image_path`.
- **Validation limits**: `App\Rules\ImageUploadRules` (`required()` / `optional()`)
  accepts only raster `jpg`, `jpeg`, `png`, and `webp` uploads up to 5 MB (`5120` KB)
  with dimensions between 1x1 and 8192x8192 pixels. SVG files, spoofed extensions,
  and external URLs are rejected; `StoreImage` also verifies actual image headers via
  `getimagesize()` before storing.
- **Replacement and deletion**: Models using `App\Concerns\ManagesImageFiles` remove
  previous or deleted files through `App\Actions\Media\DeleteImage` inside
  `DB::afterCommit(...)`, and `StoreImage` registers `DB::afterRollBack(...)` cleanup
  so failed transactions do not leave orphan files or delete live images.
- **URL resolution and fallback**: `App\Actions\Media\ResolveImageUrl` (exposed via
  model URL accessors such as `photo_url`, `image_url`, and `avatar_url`) returns
  `Storage::disk('public')->url($path)` when the managed file exists on disk, or falls
  back to the local asset `/images/image-placeholder.svg` when absent or missing.

## Homepage media slots

`homepage_media` is the library and `homepage_slots` stores the two active selections:

- **Structural rows**: `homepage_slots` keeps exactly one `hero` and one `banner` row,
  enforced by a unique index on `slot`. `HomepageSlotSeeder` creates them in every
  environment through `DatabaseSeeder`; demo media selections are only attached when
  `DemoContentSeeder::shouldSeed()` is true, and reruns never reset an existing
  selection.
- **Activation**: `App\Actions\Homepage\ActivateMediaSlot::handle()` activates a
  persisted `HomepageMedia` item for one `App\Enums\HomepagePosition` slot inside
  `DB::transaction()`. It preserves the other slot, allows the same media item in both
  slots, and skips writes when the requested selection is already active. Admin routes
  and UI for activation belong to GitHub Issue #38 (planning ID `OSIS-37`).
- **Public resolution**: `App\Actions\Homepage\ResolveActiveHomepageMedia::handle()`
  eager-loads both slot relationships once and returns only `title`, `image_url`, and
  `is_placeholder` per slot. Empty slots, missing slot rows, and media whose file is
  gone resolve to the local placeholder asset, so public props never expose a broken
  URL or an internal storage path.
- **Deletion**: `homepage_slots.homepage_media_id` uses `nullOnDelete()`. Deleting
  active media clears the reference, keeps both slot rows, and leaves the resolver
  returning the placeholder while `ManagesImageFiles` still removes the stored file.

## Dana OSIS finance configuration and summary

Finance data is administrator-only and must never be exposed through public routes
or public Inertia props. This section covers the configuration and query foundation
for the Dana OSIS admin feature (Issue #39).

- **Single category source**: `config/osis.php` (`osis.finance.categories`) stores the
  approved Indonesian category names keyed by the `App\Enums\TransactionType` backing
  values (`income`, `expense`). `TransactionType::categories()` reads that configuration,
  and `FinanceTransactionFactory` uses it too, so categories are added or renamed in
  exactly one place for validation, factories, seeders, and future admin forms.
  Each category belongs to one transaction type only.
- **Category validation**: `App\Rules\FinanceCategory` rejects unknown categories,
  categories from the other transaction type, and invalid transaction types. The
  constructor accepts the selected `TransactionType` case, its string value, or raw
  request input:
    ```php
    'transaction_type' => ['required', Rule::enum(TransactionType::class)],
    'category' => ['required', 'string', new FinanceCategory($this->input('transaction_type'))],
    ```
    Validation messages live under the `osis.finance.*` keys in `lang/id/osis.php`.
- **Summary query**: `App\Actions\Finance\FinanceSummary::handle()` returns
  `array{income: int, expense: int, balance: int, is_negative: bool}`. Totals come from
  one portable SQL aggregate (`SUM(CASE WHEN transaction_type = ? ... END)`) compatible
  with MySQL 8.x, MariaDB 10.4, and SQLite, so no transaction rows are loaded into PHP.
  An empty ledger returns zeroes for all totals, amounts stay whole Rupiah integers, and
  `balance` is `income - expense` without clamping.
- **Presentation contract for Issue #39**: the Dana OSIS summary cards must render the
  balance in rose when `is_negative` is `true`. A negative `balance` is a valid signed
  value, not an error.

## Admin area and authentication boundary

- **Route group**: `routes/admin.php` is registered in `bootstrap/app.php` under the
  `/admin` URL prefix and `admin.*` route name prefix with `web` and `auth`
  middleware. All admin routes must remain inside this authenticated group.
- **Authentication**: Admin access is protected by Laravel's server-side session
  authentication (`auth` middleware) via username login. Unauthenticated requests
  redirect to `/login`, and successful logins redirect to `/admin`.
- **Single-role administrator model**: There is no public registration, no `verified`
  email-verification middleware, and no separate role or permission system; every
  authenticated application account accesses `/admin`.
- **Placeholder dashboard**: `GET /admin` (`admin.dashboard`,
  `App\Http\Controllers\Admin\DashboardController@index`) currently renders the minimal
  placeholder Inertia page `resources/js/pages/admin/dashboard.tsx` until the full admin
  shell and CMS features are built.

## Administrator account settings

Authenticated administrators manage their own account under `/settings`:

- **Profile (`GET/PATCH /settings/profile`)**: Updates `name`, `username`, and optional
  `email` via `App\Http\Controllers\Settings\ProfileController` and
  `App\Http\Requests\Settings\ProfileUpdateRequest`. `username` and `email` are trimmed
  and normalized to lowercase, blank `email` values are stored as `null`, and uniqueness
  validation ignores the authenticated user.
- **Password (`PUT /settings/password`)**: Updates the administrator password via
  `App\Http\Controllers\Settings\SecurityController` after validating `current_password`
  and confirming the new password against `Password::defaults()`.
- **Optional TOTP 2FA (`GET /settings/security`)**: Protected by Fortify's password
  confirmation (`RequirePassword`). Administrators can enroll with a QR code or setup key,
  confirm with a 6-digit TOTP code, view or regenerate recovery codes, and disable 2FA.
- **Shared Inertia user payload**: `HandleInertiaRequests` shares only `id`, `name`,
  `username`, and nullable `email` under `auth.user`.
- **Intentionally excluded**: Email verification, passkey management, appearance switching,
  and self-service account deletion remain disabled.
