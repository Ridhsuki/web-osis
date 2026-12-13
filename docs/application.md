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
  `APP_FAKER_LOCALE`, and `APP_TIMEZONE` into the cached configuration. Rebuild the
  config cache after changing any of these environment variables.
- Vite inlines `VITE_APP_NAME` at build time (`npm run build`). Rebuild frontend assets
  if `APP_NAME` or `VITE_APP_NAME` changes.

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
