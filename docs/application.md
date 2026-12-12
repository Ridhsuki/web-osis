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
