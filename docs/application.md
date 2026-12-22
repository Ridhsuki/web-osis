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
- **Upload optimization**: `App\Actions\Media\OptimizeImage` runs during
  `StoreImage` when GD is available. It downscales the longest edge to 1920 px,
  preserves aspect ratio and format, recompresses JPEG/WebP at quality 82 and PNG at
  compression level 9, preserves PNG/WebP transparency, and normalizes JPEG EXIF
  orientation. If GD/memory is unavailable, encoding fails, or recompression would
  not shrink an already-small image, the original validated upload is stored
  unchanged.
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
  one portable SQL aggregate (`SUM(CASE WHEN transaction_type = ? ... END)`) on the
  verified database targets MySQL 8.4 and SQLite, so no transaction rows are loaded into PHP.
  An empty ledger returns zeroes for all totals, amounts stay whole Rupiah integers, and
  `balance` is `income - expense` without clamping.
- **Presentation contract for Issue #39**: the Dana OSIS summary cards must render the
  balance in rose when `is_negative` is `true`. A negative `balance` is a valid signed
  value, not an error.

## Admin area and authentication boundary

- **Route group**: `routes/admin.php` is registered in `bootstrap/app.php` under the
  `/admin` URL prefix and `admin.*` route name prefix with `web` and `auth`
  middleware. All admin routes must remain inside this authenticated group.
- **Registered routes**:
    - `GET /admin` (`admin.dashboard`) → `App\Http\Controllers\Admin\DashboardController@index`
    - `GET /admin/beranda-media` (`admin.homepage-media.index`) → `App\Http\Controllers\Admin\HomepageMediaController@index`
    - `POST /admin/beranda-media` (`admin.homepage-media.store`) → `App\Http\Controllers\Admin\HomepageMediaController@store`
    - `PUT|PATCH /admin/beranda-media/{homepageMedia}` (`admin.homepage-media.update`) → `App\Http\Controllers\Admin\HomepageMediaController@update`
    - `DELETE /admin/beranda-media/{homepageMedia}` (`admin.homepage-media.destroy`) → `App\Http\Controllers\Admin\HomepageMediaController@destroy`
    - `POST /admin/beranda-media/{homepageMedia}/aktifkan` (`admin.homepage-media.activate`) → `App\Http\Controllers\Admin\HomepageMediaController@activate`
    - `GET /admin/pilar` (`admin.pillars.index`) → `App\Http\Controllers\Admin\PillarController@index`
    - `POST /admin/pilar` (`admin.pillars.store`) → `App\Http\Controllers\Admin\PillarController@store`
    - `PUT|PATCH /admin/pilar/{pillar}` (`admin.pillars.update`) → `App\Http\Controllers\Admin\PillarController@update`
    - `DELETE /admin/pilar/{pillar}` (`admin.pillars.destroy`) → `App\Http\Controllers\Admin\PillarController@destroy`
    - `GET /admin/divisi` (`admin.divisions.index`) → `App\Http\Controllers\Admin\DivisionController@index`
    - `POST /admin/divisi` (`admin.divisions.store`) → `App\Http\Controllers\Admin\DivisionController@store`
    - `PUT|PATCH /admin/divisi/{division}` (`admin.divisions.update`) → `App\Http\Controllers\Admin\DivisionController@update`
    - `DELETE /admin/divisi/{division}` (`admin.divisions.destroy`) → `App\Http\Controllers\Admin\DivisionController@destroy`
    - `GET /admin/anggota` (`admin.members.index`) → `App\Http\Controllers\Admin\MemberController@index`
    - `POST /admin/anggota` (`admin.members.store`) → `App\Http\Controllers\Admin\MemberController@store`
    - `PUT|PATCH /admin/anggota/{member}` (`admin.members.update`) → `App\Http\Controllers\Admin\MemberController@update`
    - `DELETE /admin/anggota/{member}` (`admin.members.destroy`) → `App\Http\Controllers\Admin\MemberController@destroy`
    - `GET /admin/berita` (`admin.news.index`) → `App\Http\Controllers\Admin\NewsArticleController@index`
    - `POST /admin/berita` (`admin.news.store`) → `App\Http\Controllers\Admin\NewsArticleController@store`
    - `PUT|PATCH /admin/berita/{newsArticle}` (`admin.news.update`) → `App\Http\Controllers\Admin\NewsArticleController@update`
    - `DELETE /admin/berita/{newsArticle}` (`admin.news.destroy`) → `App\Http\Controllers\Admin\NewsArticleController@destroy`
    - `GET /admin/galeri` (`admin.gallery.index`) → `App\Http\Controllers\Admin\GalleryItemController@index`
    - `POST /admin/galeri` (`admin.gallery.store`) → `App\Http\Controllers\Admin\GalleryItemController@store`
    - `PUT|PATCH /admin/galeri/{galleryItem}` (`admin.gallery.update`) → `App\Http\Controllers\Admin\GalleryItemController@update`
    - `DELETE /admin/galeri/{galleryItem}` (`admin.gallery.destroy`) → `App\Http\Controllers\Admin\GalleryItemController@destroy`
    - `GET /admin/dana-osis` (`admin.finance.index`) → `App\Http\Controllers\Admin\FinanceTransactionController@index`
    - `POST /admin/dana-osis` (`admin.finance.store`) → `App\Http\Controllers\Admin\FinanceTransactionController@store`
    - `PUT|PATCH /admin/dana-osis/{financeTransaction}` (`admin.finance.update`) → `App\Http\Controllers\Admin\FinanceTransactionController@update`
    - `DELETE /admin/dana-osis/{financeTransaction}` (`admin.finance.destroy`) → `App\Http\Controllers\Admin\FinanceTransactionController@destroy`
- **Authentication**: Admin access is protected by Laravel's server-side session
  authentication (`auth` middleware) via username login. Unauthenticated requests
  redirect to `/login`, and successful logins redirect to `/admin`.
- **Single-role administrator model**: There is no public registration, no `verified`
  email-verification middleware, and no separate role or permission system; every
  authenticated application account accesses `/admin`.

## Admin shell and dashboard

- **Dedicated layout**: `resources/js/app.tsx` maps every `admin/*` Inertia page to
  `resources/js/layouts/admin-layout.tsx` (`AdminLayout`), keeping the admin panel
  separate from `PublicLayout`, `AuthLayout`, and `AppLayout`.
- **Sidebar navigation and ordering**: `resources/js/lib/admin-navigation.ts` defines
  the canonical navigation order shared by the fixed desktop sidebar (`w-72`) and the
  mobile overlay (`resources/js/components/admin-navigation.tsx`):
    1. `Beranda` (`/admin`, `admin.dashboard`)
    2. `Beranda Media` (`/admin/beranda-media`, `admin.homepage-media.index`)
    3. `Pilar` (`/admin/pilar`, `admin.pillars.index`)
    4. `Divisi` (`/admin/divisi`, `admin.divisions.index`)
    5. `Anggota` (`/admin/anggota`, `admin.members.index`)
    6. `Berita` (`/admin/berita`, `admin.news.index`)
    7. `Galeri` (`/admin/galeri`, `admin.gallery.index`)
    8. `Dana OSIS` (`/admin/dana-osis`, `admin.finance.index`)
- **Active navigation matching**: Centralized in `isAdminNavigationItemActive()` and
  `activeAdminNavigationItem()` inside `resources/js/lib/admin-navigation.ts`. `/admin`
  matches exactly so it never highlights on nested `/admin/*` pages; module routes
  match both exact and nested paths (`path` or `path/*`) and expose `aria-current="page"`.
  Upcoming `href: null` items never become active links.
- **Mobile navigation overlay**: On viewports below `lg`, `AdminLayout` renders a
  Radix `Sheet` (`resources/js/components/ui/sheet.tsx` with `showCloseButton={false}`
  and an explicit `SheetClose` button) triggered by `[data-test="admin-mobile-menu-trigger"]`.
  Radix handles focus trapping, Escape dismissal, background inerting, and focus
  restoration back to the trigger; route changes also close the sheet.
- **Topbar account menu**: Displays `auth.user` initials, name, and username in a Radix
  `DropdownMenu` rendering `resources/js/components/user-menu-content.tsx`, which links
  to account settings (`GET /settings/profile`, `profile.edit`) and performs logout via
  an Inertia `POST /logout` (`logout`) button while flushing client cache.
- **Dashboard statistics and latest content (`DashboardController@index`)**:
    - **Counts**: Live database counts for `Division`, `Member` (single aggregate query
      splitting `total`, `ikhwan` via `Gender::Male`, and `akhwat` via `Gender::Female`),
      `NewsArticle`, and `GalleryItem`. Zero counts return `0` across all fields.
    - **Latest content (5-record limit)**:
        - `latestNews`: top 5 `NewsArticle` rows ordered by `published_date DESC`, `id DESC`,
          exposing only `id`, `title`, `slug`, `published_date`, `published_date_label`,
          `image_url`, and public `url` (never `image_path` or `content`).
        - `latestMembers`: top 5 `Member` rows with eager-loaded `division:id,name` ordered
          by `created_at DESC`, `id DESC`, exposing only `id`, `name`, `gender_label`,
          `division_name`, and `photo_url` (never `photo_path`, `vision_mission`, or `division_id`).
        - `latestGallery`: top 5 `GalleryItem` rows ordered by `created_at DESC`, `id DESC`,
          exposing only `id`, `title`, and `image_url` (never `image_path` or `description`).
    - **Query & privacy boundaries**: Bounded to 8 database queries per request (no N+1),
      uses model public URL accessors with placeholder fallbacks, and never exposes
      `FinanceTransaction` data.
- **Quick actions and temporary module landing placeholders**:
    - The five dashboard quick actions link directly via Wayfinder helpers to the
      registered routes: `Tambah Divisi Baru` (`admin.divisions.index`), `Tambah Anggota Baru`
      (`admin.members.index`), `Publikasikan Berita` (`admin.news.index`), `Unggah Galeri`
      (`admin.gallery.index`), and `Ganti Foto Hero & Banner Beranda` (`admin.homepage-media.index`).
    - Beranda Media, Pilar, Divisi, Anggota, Berita, Galeri, and Dana OSIS all resolve
      to live authenticated CRUD pages.

## Admin shell and dashboard

- **Dedicated layout**: `resources/js/app.tsx` maps every `admin/*` Inertia page to
  `resources/js/layouts/admin-layout.tsx` (`AdminLayout`), keeping the admin panel
  separate from `PublicLayout`, `AuthLayout`, and `AppLayout`.
- **Sidebar navigation and ordering**: `resources/js/lib/admin-navigation.ts` defines
  the canonical navigation order shared by the fixed desktop sidebar (`w-72`) and the
  mobile overlay (`resources/js/components/admin-navigation.tsx`):
    1. `Beranda` (`/admin`, `admin.dashboard`)
    2. `Beranda Media` (`/admin/beranda-media`, `admin.homepage-media.index`)
    3. `Pilar` (`/admin/pilar`, `admin.pillars.index`)
    4. `Divisi` (`/admin/divisi`, `admin.divisions.index`)
    5. `Anggota` (`/admin/anggota`, `admin.members.index`)
    6. `Berita` (`/admin/berita`, `admin.news.index`)
    7. `Galeri` (`/admin/galeri`, `admin.gallery.index`)
    8. `Dana OSIS` (`/admin/dana-osis`, `admin.finance.index`)
- **Active navigation matching**: Centralized in `isAdminNavigationItemActive()` and
  `activeAdminNavigationItem()` inside `resources/js/lib/admin-navigation.ts`. `/admin`
  matches exactly so it never highlights on nested `/admin/*` pages; module routes
  match both exact and nested paths (`path` or `path/*`) and expose `aria-current="page"`.
  Upcoming `href: null` items never become active links.
- **Mobile navigation overlay**: On viewports below `lg`, `AdminLayout` renders a
  Radix `Sheet` (`resources/js/components/ui/sheet.tsx` with `showCloseButton={false}`
  and an explicit `SheetClose` button) triggered by `[data-test="admin-mobile-menu-trigger"]`.
  Radix handles focus trapping, Escape dismissal, background inerting, and focus
  restoration back to the trigger; route changes also close the sheet.
- **Topbar account menu**: Displays `auth.user` initials, name, and username in a Radix
  `DropdownMenu` rendering `resources/js/components/user-menu-content.tsx`, which links
  to account settings (`GET /settings/profile`, `profile.edit`) and performs logout via
  an Inertia `POST /logout` (`logout`) button while flushing client cache.
- **Dashboard statistics and latest content (`DashboardController@index`)**:
    - **Counts**: Live database counts for `Division`, `Member` (single aggregate query
      splitting `total`, `ikhwan` via `Gender::Male`, and `akhwat` via `Gender::Female`),
      `NewsArticle`, and `GalleryItem`. Zero counts return `0` across all fields.
    - **Latest content (5-record limit)**:
        - `latestNews`: top 5 `NewsArticle` rows ordered by `published_date DESC`, `id DESC`,
          exposing only `id`, `title`, `slug`, `published_date`, `published_date_label`,
          `image_url`, and public `url` (never `image_path` or `content`).
        - `latestMembers`: top 5 `Member` rows with eager-loaded `division:id,name` ordered
          by `created_at DESC`, `id DESC`, exposing only `id`, `name`, `gender_label`,
          `division_name`, and `photo_url` (never `photo_path`, `vision_mission`, or `division_id`).
        - `latestGallery`: top 5 `GalleryItem` rows ordered by `created_at DESC`, `id DESC`,
          exposing only `id`, `title`, and `image_url` (never `image_path` or `description`).
    - **Query & privacy boundaries**: Bounded to 8 database queries per request (no N+1),
      uses model public URL accessors with placeholder fallbacks, and never exposes
      `FinanceTransaction` data.
- **Quick actions and temporary module landing placeholders**:
    - The five dashboard quick actions link directly via Wayfinder helpers to the
      registered routes: `Tambah Divisi Baru` (`admin.divisions.index`), `Tambah Anggota Baru`
      (`admin.members.index`), `Publikasikan Berita` (`admin.news.index`), `Unggah Galeri`
      (`admin.gallery.index`), and `Ganti Foto Hero & Banner Beranda` (`admin.homepage-media.index`).
    - Beranda Media, Pilar, Divisi, Anggota, Berita, and Galeri resolve to live
      CRUD pages.
    - Full CRUD functionality for Dana OSIS remains scheduled for Issue #39.

## Admin Divisi CRUD

Authenticated administrators manage organizational divisions under `/admin/divisi`:

- **Controller & requests**: `App\Http\Controllers\Admin\DivisionController`
  provides `index`, `store`, `update`, and `destroy`, backed by
  `App\Http\Requests\Admin\StoreDivisionRequest` and
  `App\Http\Requests\Admin\UpdateDivisionRequest` (sharing rules via
  `App\Concerns\DivisionValidationRules`).
- **Listing & member counts**: `index` renders `admin/divisions/index` ordered
  deterministically by `sort_order ASC, id ASC` with `withCount('members')`
  (single query, no N+1).
- **Validation**:
    - `name`: trimmed, `required`, `string`, `max:191`, and unique via the
      case-insensitive `name_key` (`Division::normalizeNameKey()`), ignoring
      the current division ID on update.
    - `sort_order`: `required`, `integer`, `min:1`, `max:4294967295`.
- **Restricted deletion**: `destroy` checks `$division->members()->exists()`
  first and preserves the database `ON DELETE RESTRICT` foreign key on
  `members.division_id`. If members exist (or if a concurrent insert triggers a
  foreign-key `QueryException`), deletion is aborted with an actionable
  Indonesian validation error (`division`) and error flash toast, leaving all
  member records intact. Unrelated database exceptions are re-thrown.

## Admin Anggota CRUD

Authenticated administrators manage OSIS members under `/admin/anggota`:

- **Controller & requests**: `App\Http\Controllers\Admin\MemberController`
  provides `index`, `store`, `update`, and `destroy`, backed by
  `App\Http\Requests\Admin\StoreMemberRequest` and
  `App\Http\Requests\Admin\UpdateMemberRequest` (sharing validation via
  `App\Concerns\MemberValidationRules` and query filtering via
  `App\Concerns\FiltersMembers`).
- **Listing, search, and division filter**:
    - `index` renders `admin/members/index` (`resources/js/pages/admin/members/index.tsx`),
      eager-loading `division:id,name` (`15` members per page, ordered newest
      first) and exposing `photo_url` via `Member::photo_url` without exposing
      internal `photo_path` strings.
    - Server-side `q` (case-insensitive `LIKE` with escaped wildcards across
      `members.name` and `members.vision_mission`, capped at 100 characters)
      and `division_id` (validated against existing `divisions`) combine with
      AND semantics and are preserved in pagination links and out-of-range page
      redirects.
- **Validation**:
    - `name`: trimmed, `required`, `string`, `max:150`.
    - `division_id`: `required`, `integer`, must exist in `divisions.id`.
    - `gender`: `required`, valid `App\Enums\Gender` value (`male` or `female`,
      displayed as `Ikhwan` or `Akhwat`).
    - `vision_mission`: trimmed, `required`, `string`, `max:5000`.
    - `photo_path`: optional uploaded raster image validated with
      `App\Rules\ImageUploadRules::optional()` (`jpg`, `jpeg`, `png`, `webp`,
      max 5 MB / 5120 KB, dimensions `1x1`–`8192x8192`, SVG and non-file string
      URLs or base64 data URIs rejected).
    - `remove_photo`: optional boolean flag on update to clear `photo_path`
      without deleting the member record.
- **Photo lifecycle & public disk storage**:
    - Uploads are stored on Laravel's `public` disk (`storage/app/public`,
      served from `/storage` via `php artisan storage:link`) under
      `osis/members/{uuid}.{ext}` (`MediaDirectory::Members`) through
      `App\Actions\Media\StoreImage`.
    - Create, update, and delete persistence run inside `DB::transaction()`.
      If a database write fails after upload, `StoreImage` (`DB::afterRollBack`)
      and controller exception cleanup remove the newly uploaded file via
      `App\Actions\Media\DeleteImage` so no orphan file remains.
    - On update with a new upload, photo removal (`remove_photo=true`), or
      member deletion, `App\Concerns\ManagesImageFiles` schedules
      `DeleteImage` inside `DB::afterCommit()` only after verifying no other
      record references the same path. Unchanged photos are preserved, and
      missing/removed photos fall back to `/images/image-placeholder.svg` via
      `App\Actions\Media\ResolveImageUrl`.

## Admin Berita CRUD

Authenticated administrators manage news articles under `/admin/berita`:

- **Controller & requests**: `App\Http\Controllers\Admin\NewsArticleController`
  provides `index`, `store`, `update`, and `destroy`, backed by
  `App\Http\Requests\Admin\StoreNewsArticleRequest` and
  `App\Http\Requests\Admin\UpdateNewsArticleRequest` (sharing validation and
  slug resolution via `App\Concerns\NewsArticleValidationRules` and
  `App\Concerns\GeneratesUniqueSlug`).
- **Route model binding & listing**:
    - `NewsArticle` uses `slug` as its route key (`NewsArticle::getRouteKeyName()`
      with case-normalized `resolveRouteBinding()`), so `PUT|PATCH /admin/berita/{newsArticle}`
      and `DELETE /admin/berita/{newsArticle}` resolve articles by slug just like
      public `/berita/{slug}` (`news.show`).
    - `index` renders `admin/news/index` (`resources/js/pages/admin/news/index.tsx`),
      paginated at `15` articles per page and ordered newest first
      (`published_date DESC, id DESC`), exposing `image_url`, `has_image`, and
      `public_url` without leaking internal `image_path` strings. Out-of-range
      page requests redirect to the last valid page.
- **Validation**:
    - `title`: trimmed, `required`, `string`, `max:255` (`NewsArticle::MAX_TITLE_LENGTH`).
    - `published_date`: `bail`, `required`, `date`, `after_or_equal:1000-01-01`,
      `before_or_equal:9999-12-31`, persisted as a `YYYY-MM-DD` `date` column.
    - `content`: trimmed, `required`, `string`, `max:50000`
      (`NewsArticle::MAX_CONTENT_LENGTH`, safely within `longText` and MySQL packet bounds).
    - `image_path`: optional uploaded raster image validated with
      `App\Rules\ImageUploadRules::optional()` (`jpg`, `jpeg`, `png`, `webp`,
      max 5 MB / 5120 KB, dimensions `1x1`–`8192x8192`, rejecting SVG, spoofed MIME
      types, external URLs, base64 data URIs, and manual storage paths).
    - `regenerate_slug` (update only): `sometimes`, `boolean`. Raw `slug` input
      from clients is ignored.
- **Slug generation, stability, and explicit regeneration**:
    - On create, `GeneratesUniqueSlug::resolveSlugForRequest()` generates a unique
      lowercase Indonesian-transliterated slug from `title`, appending numeric
      suffixes (`-2`, `-3`, …) on collision within the 191-character column limit.
    - On edit, changing `title`, `published_date`, or `content` preserves the
      existing `slug` so published `/berita/{slug}` URLs stay stable.
    - Enabling `regenerate_slug` (`Perbarui slug berdasarkan judul` in the edit modal,
      which shows an explicit URL-change warning) regenerates a unique slug from
      the updated `title` while ignoring the current article ID.
- **Cover image lifecycle & public news integration**:
    - Uploaded cover images are stored on Laravel's `public` disk under
      `osis/news/{uuid}.{ext}` (`MediaDirectory::News`) via `App\Actions\Media\StoreImage`.
    - Updates without a new file preserve the existing `image_path`; updates with
      a new file or article deletions run inside `DB::transaction()`, letting
      `App\Concerns\ManagesImageFiles` remove unreferenced previous/deleted files
      in `DB::afterCommit()`, while `StoreImage` (`DB::afterRollBack`) and controller
      exception handlers remove new uploads if persistence fails.
    - Changes immediately appear on public `/berita` (`news.index`), `/berita/{slug}`
      (`news.show`), admin dashboard statistics/latest news, and the shared public
      navbar search index (`BuildPublicSearchIndex`).

## Admin Galeri CRUD

Authenticated administrators manage gallery documentation under `/admin/galeri`:

- **Controller & requests**: `App\Http\Controllers\Admin\GalleryItemController`
  provides `index`, `store`, `update`, and `destroy`, backed by
  `App\Http\Requests\Admin\StoreGalleryItemRequest` and
  `App\Http\Requests\Admin\UpdateGalleryItemRequest` (sharing validation via
  `App\Concerns\GalleryItemValidationRules`).
- **Route model binding & listing**:
    - `PUT|PATCH /admin/galeri/{galleryItem}` and `DELETE /admin/galeri/{galleryItem}`
      resolve `GalleryItem` records by their numeric primary key.
    - `index` renders `admin/gallery/index` (`resources/js/pages/admin/gallery/index.tsx`)
      as a responsive card grid (`1` column on mobile, `2` on small screens, `3` on
      large screens), paginated at `12` items per page and ordered newest first
      (`created_at DESC, id DESC`). Each card exposes `id`, `title`, `description`,
      and `image_url` without leaking internal `image_path` strings. Out-of-range
      page requests redirect to the last valid page.
- **Validation**:
    - `title`: trimmed, `required`, `string`, `max:255` (`GalleryItem::MAX_TITLE_LENGTH`,
      matching the `VARCHAR(255)` column).
    - `description`: trimmed, `required`, `string`, `max:5000`
      (`GalleryItem::MAX_DESCRIPTION_LENGTH`, safely within the non-nullable `TEXT`
      column and consistent with other `TEXT`-backed editorial fields).
    - `image_path` (create): required uploaded raster image validated with
      `App\Rules\ImageUploadRules::required()`. Creation fails without an image and
      no `GalleryItem` row is written.
    - `image_path` (update): optional uploaded raster image validated with
      `App\Rules\ImageUploadRules::optional()`. The stored image is retained when no
      replacement file is submitted, so no update can leave a gallery item without
      an image. There is no image-removal-only action.
    - Every image upload shares the project media policy: `jpg`, `jpeg`, `png`, and
      `webp` only, maximum 5 MB / 5120 KB, dimensions `1x1`–`8192x8192`, rejecting
      SVG, spoofed MIME types, invalid image content, external URLs, base64 data
      URIs, and manually supplied storage paths. Frontend-supplied `image_path`
      strings never replace an actual uploaded file.
- **Image lifecycle & public disk storage**:
    - Images are stored on Laravel's `public` disk under `osis/gallery/{uuid}.{ext}`
      (`MediaDirectory::Gallery`) through `App\Actions\Media\StoreImage`. The
      relative path is persisted in `gallery_items.image_path`.
    - Create, update, and delete persistence run inside `DB::transaction()`. If a
      database write fails after upload, `StoreImage` (`DB::afterRollBack`) and the
      controller exception cleanup remove the newly uploaded file via
      `App\Actions\Media\DeleteImage`, so no orphan file remains and the previous
      image is preserved.
    - On replacement, the new file is stored first and the database reference is
      updated inside the transaction. `App\Concerns\ManagesImageFiles` schedules
      deletion of the previous file inside `DB::afterCommit()` only after verifying
      no other record references the same path. The database never points at a file
      that has already been deleted, and a failed after-commit cleanup cannot remove
      the newly committed image because the controller registers an
      `imageCommitted` after-commit flag before any model cleanup callback.
    - Deleting an item deletes the Eloquent record first and removes its managed
      image after commit through the same shared lifecycle hooks; files still
      referenced by another gallery item are preserved.
- **Multipart method spoofing**: The admin gallery form always submits through
  `POST` with `forceFormData: true`. Edit submissions add `_method=PUT` to the
  multipart form body, while create submissions stay plain `POST` requests. An
  ordinary `POST` to the update URL without method spoofing is rejected with `405`.
- **Public gallery integration**: Changes appear immediately on public `/galeri`
  (`gallery.index`), which keeps its existing newest-first ordering, `12`-per-page
  pagination, `image_url` accessor, and placeholder fallback. Updated titles and
  descriptions are reflected, replaced images resolve to the new file, and deleted
  items disappear from the public listing.

## Admin Pilar CRUD

Authenticated administrators manage organizational pillars under `/admin/pilar`:

- **Routes & controller**: `GET /admin/pilar` (`admin.pillars.index`),
  `POST /admin/pilar` (`admin.pillars.store`),
  `PUT|PATCH /admin/pilar/{pillar}` (`admin.pillars.update`), and
  `DELETE /admin/pilar/{pillar}` (`admin.pillars.destroy`) are served by
  `App\Http\Controllers\Admin\PillarController`, backed by
  `App\Http\Requests\Admin\StorePillarRequest` and
  `App\Http\Requests\Admin\UpdatePillarRequest` (sharing validation via
  `App\Concerns\PillarValidationRules`). Route model binding uses the numeric
  primary key.
- **Listing & ordering**: `index` renders `admin/pillars/index`
  (`resources/js/pages/admin/pillars/index.tsx`) as a responsive card grid ordered
  by `sort_order ASC, id ASC`. Equal `sort_order` values are allowed and always
  tie-break by `id`, matching the public Beranda order. The page exposes
  `avatar_url` per pillar plus a `memberPhotos` picker list (`id`, `name`,
  `photo_url` only) limited to members whose stored member photo exists on the
  public disk. No `avatar_path` or `photo_path` value reaches the browser.
- **Validation**:
    - `title`: trimmed, `required`, `string`, `max:191` (`Pillar::MAX_TITLE_LENGTH`,
      matching the `VARCHAR(191)` column).
    - `description`: trimmed, `required`, `string`, `max:5000`
      (`Pillar::MAX_DESCRIPTION_LENGTH`, safely within the non-nullable `TEXT` column).
    - `sort_order`: trimmed, `required`, `integer`, `min:1`, `max:4294967295`
      matching the unsigned integer column. Duplicate values are permitted.
    - `avatar_path` (icon): optional uploaded raster image validated with
      `App\Rules\ImageUploadRules::optional()`: `jpg`, `jpeg`, `png`, `webp` only,
      maximum 5 MB / `5120` KB, dimensions `1x1`–`8192x8192`. SVG, spoofed MIME
      types or extensions, invalid image bytes, external URLs, base64 data URIs,
      and manually supplied storage path strings are rejected.
    - `source_member_id`: optional member photo selection validated with
      `exists:members,id` plus a server-side check that the member owns a managed
      `osis/members/...` photo that exists on the public disk.
    - Submitting an uploaded icon and `source_member_id` together is rejected with
      an Indonesian error on `source_member_id`; the request never silently picks
      one source.
- **Icon sources and copying**:
    - **Upload**: `App\Actions\Media\StoreImage` stores the file under
      `osis/pillars/{uuid}.{ext}` (`MediaDirectory::Pillars`) and the relative path
      is persisted in `pillars.avatar_path`.
    - **Member photo**: the server loads the selected `Member`, reads its stored
      `photo_path`, verifies it is an existing managed file inside
      `MediaDirectory::Members`, then copies it with
      `App\Actions\Media\CopyImage` into a new uniquely named file under
      `osis/pillars/{uuid}.{ext}`. The extension is detected from the actual image
      bytes. Only the copied path is persisted, so the member's original
      `photo_path` is never assigned to `pillars.avatar_path`.
    - **No icon**: `avatar_path` is nullable. Creating or updating without an icon
      preserves the column null/current value, and `Pillar::avatar_url` falls back
      to `/images/image-placeholder.svg`. There is no icon-removal-only action.
- **Lifecycle & transaction safety**:
    - Create, update, and delete persistence run inside `DB::transaction()`.
      `StoreImage` and `CopyImage` register `DB::afterRollBack(...)` cleanup, and
      the controller also deletes a newly created file when persistence fails, so
      no orphan upload or copy remains and the previous icon is preserved.
    - On replacement, the new file is created first and the database reference is
      updated inside the transaction. `App\Concerns\ManagesImageFiles` deletes the
      previous pillar file inside `DB::afterCommit()` only when no remaining pillar
      references the same path.
    - The update flow registers an `imageCommitted` after-commit flag before any
      model cleanup callback, so an after-commit cleanup failure cannot delete the
      newly committed icon. Deletion only removes the pillar's own managed file
      after the record is deleted.
    - **File independence**: a pillar created from a member photo always has a
      different `avatar_path`. Replacing or deleting the member photo does not
      change the pillar icon, deleting the pillar does not remove the member photo,
      and replacing or deleting the pillar icon does not touch the member file.
- **Public homepage integration**: `HomeController` keeps reading pillars ordered by
  `sort_order ASC, id ASC` and exposes only `id`, `title`, `description`, and
  `avatar_url`, so new pillars, edited text/order, uploaded icons, copied member
  icons, and deletions appear immediately on public Beranda while missing icons keep
  the shared placeholder fallback.

## Admin Beranda Media

Authenticated administrators manage the homepage media library and Hero/Banner slot assignments under `/admin/beranda-media` (built on the Issue #22 slot foundation):

- **Routes & controller**: `GET /admin/beranda-media` (`admin.homepage-media.index`),
  `POST /admin/beranda-media` (`admin.homepage-media.store`),
  `PUT|PATCH /admin/beranda-media/{homepageMedia}` (`admin.homepage-media.update`),
  `DELETE /admin/beranda-media/{homepageMedia}` (`admin.homepage-media.destroy`), and
  `POST /admin/beranda-media/{homepageMedia}/aktifkan` (`admin.homepage-media.activate`)
  are served by `App\Http\Controllers\Admin\HomepageMediaController`, backed by
  `StoreHomepageMediaRequest`, `UpdateHomepageMediaRequest` (sharing
  `App\Concerns\HomepageMediaValidationRules`), and `ActivateHomepageMediaRequest`.
  Route model binding uses the numeric primary key.
- **Admin index & slot previews**: `index` renders `admin/homepage-media/index`
  (`resources/js/pages/admin/homepage-media/index.tsx`), eager-loading both
  `HomepageSlot` records (`hero`, `banner`) with their active `HomepageMedia`,
  paginating the media library at `12` items per page (`created_at DESC, id DESC`,
  redirecting out-of-range pages to the last valid page), and exposing `galleryItems`
  (`id`, `title`, `image_url` only) limited to Gallery items whose managed
  `osis/gallery/...` image exists on the public disk. Raw `image_path` values never
  reach the browser.
- **Validation**:
    - `title`: trimmed, `required`, `string`, `max:255` (`HomepageMedia::MAX_TITLE_LENGTH`).
    - `position`: trimmed, `required`, valid `App\Enums\HomepagePosition` (`hero` or `banner`).
    - `image_path`: validated with `App\Rules\ImageUploadRules::optional()` (`jpg`,
      `jpeg`, `png`, `webp`, max 5 MB / `5120` KB, dimensions `1x1`–`8192x8192`;
      rejecting SVG, spoofed MIME types/extensions, invalid bytes, external URLs,
      base64 data URIs, and manual path strings).
    - `source_gallery_item_id`: optional `GalleryItem` ID validated with
      `exists:gallery_items,id` plus server-side verification that the item owns an
      existing managed file under `MediaDirectory::Gallery`.
    - Create requires exactly one image source (upload or gallery selection); update
      retains the existing image when neither source is supplied. Submitting both
      upload and `source_gallery_item_id` is rejected with an Indonesian validation
      error on `source_gallery_item_id`.
- **Gallery import/copy & file independence**:
    - New uploads use `App\Actions\Media\StoreImage` under `osis/homepage/{uuid}.{ext}`
      (`MediaDirectory::Homepage`).
    - Gallery imports copy the trusted `GalleryItem.image_path` via
      `App\Actions\Media\CopyImage` from `MediaDirectory::Gallery` into a new unique
      file under `MediaDirectory::Homepage`, never sharing `image_path` with `GalleryItem`.
    - Deleting or replacing the source gallery image does not affect the copied homepage
      media file, and deleting or replacing the homepage media item never deletes the
      source gallery file.
    - All mutations run inside `DB::transaction()` with rollback cleanup on `StoreImage` /
      `CopyImage` and `imageCommitted` protection on `update` so after-commit cleanup
      failures never delete newly committed files.
- **Slot activation & deletion fallback**:
    - `activate` validates `slot` against `HomepagePosition` and delegates to
      `App\Actions\Homepage\ActivateMediaSlot::handle()`. One `HomepageMedia` record
      can occupy Hero, Banner, or both slots simultaneously, and updating one slot
      preserves the other.
    - Deleting a `HomepageMedia` record inside `DB::transaction()` relies on the
      `homepage_slots.homepage_media_id` `nullOnDelete()` constraint to clear any
      referencing slot(s) while preserving both `homepage_slots` rows, after which
      `ManagesImageFiles` removes unreferenced files after commit and
      `ResolveActiveHomepageMedia` returns `/images/image-placeholder.svg` for
      cleared slots on public Beranda (`HomeController`).

## Admin Dana OSIS CRUD

Authenticated administrators manage internal OSIS cash transactions under `/admin/dana-osis`:

- **Routes & controller**: `GET /admin/dana-osis` (`admin.finance.index`),
  `POST /admin/dana-osis` (`admin.finance.store`),
  `PUT|PATCH /admin/dana-osis/{financeTransaction}` (`admin.finance.update`), and
  `DELETE /admin/dana-osis/{financeTransaction}` (`admin.finance.destroy`) are served by
  `App\Http\Controllers\Admin\FinanceTransactionController`, backed by
  `App\Http\Requests\Admin\StoreFinanceTransactionRequest` and
  `App\Http\Requests\Admin\UpdateFinanceTransactionRequest` (sharing validation via
  `App\Concerns\FinanceTransactionValidationRules` and query filtering via
  `App\Concerns\FiltersFinanceTransactions`).
- **Transaction types and category rules**:
    - `transaction_type` is required and validated against `App\Enums\TransactionType`
      (`income` / `Pemasukan` and `expense` / `Pengeluaran`).
    - `category` is required and validated via `App\Rules\FinanceCategory` against
      `TransactionType::categories()` backed by `config/osis.php` (`osis.finance.categories`)
      as the single source of truth. Cross-type and unknown categories are rejected, and
      changing the transaction type in the UI clears incompatible categories and refreshes
      options from the server-provided `categories` prop.
- **Date, description, and integer amount policy**:
    - `transaction_date`: `bail`, `required`, `date`, `after_or_equal:1000-01-01`,
      `before_or_equal:9999-12-31`, persisted as `YYYY-MM-DD` without future-date caps.
    - `description`: trimmed, `required`, `string`, max `5000` characters
      (`FinanceTransaction::MAX_DESCRIPTION_LENGTH`).
    - `amount`: whole Rupiah integer (`bail`, `required`, strict base-10 integer string or
      integer check rejecting booleans, decimals, scientific notation, and formatted strings,
      `min:1`, `max:FinanceTransaction::MAX_AMOUNT` = `PHP_INT_MAX`). Stored as unsigned
      `BIGINT` in MySQL and signed 64-bit integer in SQLite.
    - Amounts and summary totals are serialized to Inertia as decimal strings and formatted
      on the frontend with `BigInt` via `resources/js/lib/format-rupiah.ts` (`formatRupiah`)
      in Indonesian Rupiah with zero decimal fractions and no floating-point precision loss.
- **SQL summary aggregation, filtering, search, and pagination**:
    - `App\Actions\Finance\FinanceSummary::handle(?Builder $query = null)` accepts an
      optional filtered query builder while preserving zero-argument backward compatibility.
      Both the `15`-item paginated listing (ordered `transaction_date DESC, id DESC`) and
      the SQL `SUM(CASE ...)` summary execute against the exact same filtered query, so
      totals always cover the complete filtered result set rather than a single page.
    - Query parameter `transaction_type` filters by `income` or `expense` (invalid values
      normalize safely to `null`); `q` (trimmed, max `100` characters, escaped `LIKE`)
      matches `description` and `category` case-insensitively. Active filters are
      preserved across pagination links, out-of-range page redirects, and updates/deletions.
    - Empty unfiltered or empty filtered results return zero totals; negative balances remain
      signed and pass `is_negative: true` so the balance card renders in rose.
- **Authentication and finance privacy**:
    - All finance routes sit inside the authenticated `admin.*` middleware group (`web`,
      `auth`), redirecting guests to `/login`. No public route, public controller, or
      `HandleInertiaRequests` shared prop ever exposes `FinanceTransaction` rows or totals.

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

## Shared Admin UX Components

Shared Admin CMS components live in `resources/js/components/admin/` (re-exported via
`resources/js/components/admin/index.ts`), paired with `resources/js/components/input-error.tsx`,
`resources/js/hooks/use-object-url.ts`, and `resources/js/lib/admin-toast.ts`. Every
existing Admin CRUD module (`divisions`, `members`, `news`, `gallery`, `pillars`,
`homepage-media`, and `finance`) consumes these shared primitives.

- **`ConfirmDialog` (`resources/js/components/admin/confirm-dialog.tsx`)**:
  Controlled confirmation modal built on Radix `Dialog` primitives (`@/components/ui/dialog`).
  Supports `open`, `onOpenChange`, `title`, `description`, optional `children` (for subject
  details or warning/error alerts), `cancelLabel` (default `Batal`), `confirmLabel`,
  `processingLabel`, `variant` (`destructive` | `default`), `processing`, `disabled`,
  `onConfirm`, `confirmTestId`, `cancelTestId`, and `preventDismissWhileProcessing` (default
  `true`). Prevents duplicate submission and blocks Escape, outside-click, and close-button
  dismissal while `processing` is active.
    ```tsx
    <ConfirmDialog
        open={deletingItem !== null}
        onOpenChange={(open) => !open && closeDeleteDialog()}
        title="Hapus Data?"
        description="Data yang dihapus tidak dapat dikembalikan."
        confirmLabel="Hapus"
        processingLabel="Menghapus..."
        processing={deleteForm.processing}
        onConfirm={handleDeleteConfirm}
    />
    ```
- **`ImageUploadField` (`resources/js/components/admin/image-upload-field.tsx`)**:
  Controlled raster image upload field accepting `id`, `name`, `label`, `value` (`File | null`),
  `onChange`, `currentImageUrl`, `previewUrlOverride`, `hasExistingImage`, `required`,
  `requiredLabel`, `accept` (default `image/jpeg,image/png,image/webp`), `disabled`,
  `processing`, `error`, `statusText`, `helperText`, `previewLayout` (`side` | `top`),
  `showUploadControls`, and composition slots (`sourceSelector`, `extraActions`, `children`).
  Delegates temporary preview URL creation and cleanup to `useObjectUrl()` / `syncObjectUrl()`
  in `resources/js/hooks/use-object-url.ts`, revoking object URLs on replacement or unmount
  without base64 conversion, `localStorage` usage, or raw path submission.
- **`EmptyState` (`resources/js/components/admin/empty-state.tsx`)**:
  Consistent empty-state panel supporting `icon` (Lucide icon or `ReactNode`), `tone`
  (`brand` | `muted`), `title`, optional `description`, `action` slot, and `compact`. Used
  separately for empty collections versus empty search/filtered results.
- **`Pagination` (`resources/js/components/admin/pagination.tsx`)**:
  Accessible `<nav>` pagination bar accepting Laravel `PaginationMeta` (`current_page`,
  `last_page`, `total`, `from`, `to`, `links`), `itemLabel`, `ariaLabel`, `previousLabel`
  (default `Sebelumnya`), `nextLabel` (default `Berikutnya`), `preserveQuery` (default `true`),
  `preserveScroll` (default `true`), and `extraQuery`. Uses Inertia `<Link>` for active
  targets, `aria-current="page"` for the current page, and `aria-disabled="true"` `<span>`
  elements (never `href="#"`) for unavailable controls.
- **`DataTable` vs. `MobileCardList`**:
    - Use **`DataTable`** (`resources/js/components/admin/data-table.tsx`) for multi-column
      desktop tabular views (`hidden overflow-x-auto md:block`) in `divisions`, `members`,
      `news`, and `finance`. Accepts `columns` (`id`, `header`, `align`, `headerClassName`,
      `cellClassName`, `cell`), `data`, `getRowKey`, optional `caption`, `emptyState`, and
      `rowTestId`.
    - Use **`MobileCardList`** (`resources/js/components/admin/mobile-card-list.tsx`) either
      with `variant="list"` (`divide-y divide-slate-100 md:hidden`) as the mobile companion to
      `DataTable` (`divisions`, `members`, `news`, `finance`), or with `variant="grid"` for
      card-first modules (`gallery`, `pillars`, `homepage-media`). Supports `renderHeader`,
      `renderContent`, and `renderActions` with `min-w-0` and `break-words` wrapping to prevent
      horizontal overflow.
- **`FormErrorSummary` and `InputError`**:
    - **`FormErrorSummary`** (`resources/js/components/admin/form-error-summary.tsx`) renders a
      deduplicated Indonesian `role="alert"` validation summary with `fieldLabels` mapping and
      automatic focus (`tabIndex={-1}`, `autoFocus`) when errors first appear.
    - **`InputError` and `getFieldErrorProps()`** (`resources/js/components/input-error.tsx`)
      render `aria-live="polite"` field errors and bind `aria-invalid` plus `aria-describedby`
      (preserving optional helper-text IDs alongside the error ID).
- **Loading, processing, and error toast conventions**:
    - **`ProcessingButton`** (`resources/js/components/admin/processing-button.tsx`) wraps
      `Button` with `<Spinner>`, `disabled={disabled || processing}`, `aria-busy`, and
      Indonesian `processingLabel` text.
    - **`createAdminRequestErrorHandlers()`** (`resources/js/lib/admin-toast.ts`) standardizes
      deduplicated Sonner error notifications (`onError`, `onHttpException`, `onNetworkError`)
      alongside Inertia flash success toasts (`useFlashToast`).
- **Accessibility checklist**:
    - Dialogs trap keyboard focus, close on `Escape` when not processing, and restore focus to
      their trigger via Radix `Dialog`.
    - Every form control pairs a `<Label htmlFor>` with `getFieldErrorProps()` (`aria-invalid`
      and `aria-describedby`), and failed submissions surface `FormErrorSummary`.
    - Submit and delete triggers use `ProcessingButton` (`disabled`, `aria-busy`) to block
      duplicate requests.
    - Desktop `DataTable` views switch to `MobileCardList` (`md:hidden`) on small screens so
      all data and actions remain reachable without horizontal page overflow.

## Public website feature testing

Public pages are covered by domain-focused Pest feature suites under `tests/Feature/`
using `RefreshDatabase` (`tests/Pest.php`):

- **Public test organization**:
    - `HomePageTest.php`: Beranda Inertia component/props, statistics, pillar and division
      ordering, featured members, latest news/gallery limits, active hero/banner media
      slots (including shared-slot and deleted-media fallbacks), and bounded query counts.
    - `DivisionPageTest.php`: Divisi ordering (`sort_order ASC, id ASC`), member grouping,
      divisions without members alongside populated divisions, empty states, and privacy.
    - `MemberDirectoryTest.php`: Anggota default listing, `division_id` and `gender`
      filters, `q` search, combined AND/OR filtering, filter reset, invalid query
      normalization, 12-per-page pagination with preserved filters, and photo fallbacks.
    - `NewsPagesTest.php`: Berita listing (`published_date DESC, id DESC`), 4-per-page
      pagination, out-of-range redirects, slug-based detail resolution and 404 handling,
      2-item related articles, plain-text XSS safety, and cover image fallbacks.
    - `GalleryPageTest.php`: Galeri newest-first ordering (`created_at DESC, id DESC`),
      12-per-page pagination, lightbox item payload and `alt` resolution, empty states,
      and missing-image fallbacks.
    - `PublicNavbarSearchTest.php`: Shared `publicSearch` index across all public routes
      and exclusion from auth/admin/settings routes, deterministic group ordering, text
      normalization, single-query `UNION ALL` execution, and frontend filter limits.
    - `PublicLayoutTest.php`, `PublicProcessingStatesTest.php`, and
      `PublicErrorPagesTest.php`: Layout isolation, processing states, and styled HTTP
      error pages.
- **Database configurations (MySQL 8.4 and SQLite)**:
    - `phpunit.xml` sets `DB_CONNECTION=mysql` and `DB_DATABASE=web_osis_test` as the
      primary test database, matching the `mysql` (`mysql:8.4`) CI job in
      `.github/workflows/tests.yml`.
    - `.github/workflows/tests.yml` runs the full suite against a file-backed SQLite
      database (`DB_CONNECTION=sqlite`, `DB_DATABASE=$RUNNER_TEMP/web_osis_test.sqlite`,
      `DB_FOREIGN_KEYS=true`) so connections persist reliably across Inertia requests.
    - Run the same file-backed SQLite setup locally with a dedicated temporary database
      file and foreign-key enforcement enabled:
      `touch /tmp/web_osis_test.sqlite && DB_CONNECTION=sqlite DB_DATABASE=/tmp/web_osis_test.sqlite DB_FOREIGN_KEYS=true php artisan test --compact`
    - Every test must execute consistently across both MySQL 8.4 and SQLite without
      engine-based skips or conditional assertions.
- **Search normalization and cross-engine expectations**:
    - `App\Concerns\FiltersMembers::applyMemberSearch()` trims/caps `q` to 100
      characters, lowercases with `mb_strtolower(..., 'UTF-8')`, escapes `%`, `_`, and `!`
      with `ESCAPE '!'`, and compares against `LOWER(members.name)` and
      `LOWER(members.vision_mission)`.
    - `App\Actions\Search\BuildPublicSearchIndex` fetches divisions, members, and news
      in one `UNION ALL` query, sorts deterministically in PHP, and normalizes
      `search_text` via `mb_strtolower(Str::squish(...), 'UTF-8')` for client-side
      `filterPublicSearchIndex()`.
    - Test fixtures and assertions target normalized application behavior rather than
      engine-default collation differences.
- **Image fixture conventions**:
    - Public feature tests use `Storage::fake('public')` with deterministic relative paths
      (`osis/{entity}/...`) and never call remote image URLs or external services.
    - Unset paths and missing physical files are verified against
      `App\Actions\Media\ResolveImageUrl::placeholderUrl()` (`/images/image-placeholder.svg`)
      with no raw `image_path`, `photo_path`, or `avatar_path` exposed in Inertia props.
