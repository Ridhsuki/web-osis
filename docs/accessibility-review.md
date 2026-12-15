# Accessibility and Responsive QA Review — Issue #44

- **Review date:** 2026-12-15
- **Branch:** `fix/accessibility-responsive-qa`
- **Base:** `main` at `3bcaa92`
- **Scope:** Public website (`Beranda`, `Divisi`, `Anggota`, `Berita`, `Berita Detail`, `Galeri`, `Error`), authentication (`Masuk`, `Konfirmasi Kata Sandi`, `Autentikasi Dua Faktor`), admin panel (`Dashboard`, `Divisi`, `Anggota`, `Berita`, `Galeri`, `Pilar`, `Beranda Media`, `Dana OSIS`), account settings (`Profil`, `Keamanan & 2FA`), and shared UI primitives/components.
- **Verification methods:** Source inspection, sRGB WCAG 2.1 contrast calculation, Vitest static-markup contract tests, Pest feature tests, and headless Chromium (150.0.7871.181) CDP checks against an isolated temporary server. Automated `axe-core` scanning, Playwright E2E scripts, and live screen-reader assistive-technology testing remain `NOT VERIFIED`, so Issue #44 stays open (`Refs #44`).

## 1. Audit Scope and Coverage

### Public pages and layouts

- `resources/js/layouts/public-layout.tsx`, `resources/js/layouts/error-layout.tsx`
- `resources/js/pages/home.tsx` (Beranda)
- `resources/js/pages/divisions.tsx` (Divisi)
- `resources/js/pages/members.tsx` (Anggota directory + filters)
- `resources/js/pages/news/index.tsx` & `resources/js/pages/news/show.tsx` (Berita listing & detail)
- `resources/js/pages/gallery/index.tsx` (Galeri + Lightbox)
- `resources/js/pages/errors/error.tsx` (403, 404, 419, 500 error views)

### Authentication and Settings

- `resources/js/layouts/auth/auth-card-layout.tsx`, `resources/js/layouts/settings/layout.tsx`
- `resources/js/pages/auth/login.tsx`, `resources/js/pages/auth/confirm-password.tsx`, `resources/js/pages/auth/two-factor-challenge.tsx`
- `resources/js/pages/settings/profile.tsx`, `resources/js/pages/settings/security.tsx`

### Admin panel

- `resources/js/layouts/admin-layout.tsx`, `resources/js/components/admin-navigation.tsx`
- `resources/js/pages/admin/dashboard.tsx`
- `resources/js/pages/admin/divisions/index.tsx`
- `resources/js/pages/admin/members/index.tsx`
- `resources/js/pages/admin/news/index.tsx`
- `resources/js/pages/admin/gallery/index.tsx`
- `resources/js/pages/admin/pillars/index.tsx`
- `resources/js/pages/admin/homepage-media/index.tsx`
- `resources/js/pages/admin/finance/index.tsx`

### Shared components and base CSS

- `resources/css/app.css`
- `resources/js/components/ui/{button,checkbox,dialog,dropdown-menu,input,input-otp,select,sheet,sidebar}.tsx`
- `resources/js/components/admin/{confirm-dialog,data-table,empty-state,form-error-summary,image-upload-field,mobile-card-list,pagination,processing-button}.tsx`
- `resources/js/components/{alert-error,fade-up,gallery-lightbox,input-error,manage-two-factor,member-card,member-detail-modal,password-input,public-footer,public-navbar,public-search-results,two-factor-recovery-codes,two-factor-setup-modal,user-menu-content}.tsx`

## 2. Findings and Shared Fixes

| ID  | Severity | Finding                                                                                                                                                                                                                                                                                                                                                                               | Resolution & Affected Files                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| --- | -------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| A1  | High     | Touch targets below 44x44px across shared buttons, inputs, selects, pagination links, lightbox controls, search results, navbar brand/actions, footer links, member filter pills, OTP slots, dropdown items, and checkboxes.                                                                                                                                                          | Updated `button.tsx` (`min-h-11` / `size-11`), `input.tsx` (`h-11`), `select.tsx` (`h-11`, `min-h-11`), `input-otp.tsx` (`h-11 w-11`, `gap-1 sm:gap-2`), `dialog.tsx` & `sheet.tsx` close buttons (`size-11`), `sidebar.tsx` trigger (`size-11`), `dropdown-menu.tsx` items (`min-h-11`), `checkbox.tsx` (`after:-inset-3.5` hit expansion), `admin/pagination.tsx`, `public-navbar.tsx`, `public-search-results.tsx`, `public-footer.tsx`, `error-layout.tsx`, `gallery-lightbox.tsx`, `member-detail-modal.tsx`, `password-input.tsx`, `admin-layout.tsx`, `home.tsx`, `members.tsx`, `news/index.tsx`, `news/show.tsx`, `gallery/index.tsx`, `errors/error.tsx`, `two-factor-challenge.tsx`, `two-factor-setup-modal.tsx`, `admin/members/index.tsx`, `admin/news/index.tsx`, `admin/pillars/index.tsx`, `admin/homepage-media/index.tsx`, `admin/finance/index.tsx`. |
| A2  | High     | Low-contrast text and placeholders (`text-slate-400` on white/surface ~2.4–2.6:1; `text-slate-500` on dark footer ~3.84:1; `--color-ink-muted` `#64748b` on `#f4f6f9` ~4.40:1; `--muted-foreground` `oklch(0.556)` on `--muted` ~4.35:1; `text-emerald-600` on white ~3.77:1; `text-brand` on `bg-brand-soft` ~4.44:1; `disabled` pagination `opacity-40`; `--input` border ~1.26:1). | Darkened `--muted-foreground` (`oklch(0.45 0 0)`) and `--input` (`oklch(0.62 0 0)`) in `resources/css/app.css`. Replaced `text-slate-400` text usages with `text-slate-500`/`text-slate-600`, footer copyright `text-slate-500` with `text-slate-400`, surface muted text with `text-slate-600`, `text-brand` on `bg-brand-soft` with `text-brand-hover`, `text-emerald-600` status/income text with `text-emerald-700`, and `placeholder:text-slate-400` with `placeholder:text-slate-600`.                                                                                                                                                                                                                                                                                                                                                                             |
| A3  | Medium   | Incomplete form validation/label associations and English defaults on 2FA and password inputs, plus missing focus indicator on hidden radio inputs in pillar/homepage-media source selectors.                                                                                                                                                                                         | Added `Label` (`sr-only`), `aria-label`, `aria-invalid`, and `aria-describedby` in `auth/two-factor-challenge.tsx` and `two-factor-setup-modal.tsx`. Localized `PasswordInput` default labels to Indonesian (`Tampilkan kata sandi` / `Sembunyikan kata sandi`) and increased right padding (`pr-12`). Added `has-[:focus-visible]:ring-3` on radio source pills and `focus-visible:ring-3` on picker buttons in `admin/pillars/index.tsx` and `admin/homepage-media/index.tsx`. Added `w-full` to `#finance-category` `SelectTrigger`.                                                                                                                                                                                                                                                                                                                                  |
| A4  | Medium   | English accessible names on shared Sheet/Dialog/Sidebar controls and missing `aria-hidden="true"` on decorative icons.                                                                                                                                                                                                                                                                | Localized close labels to `Tutup` (`dialog.tsx`, `sheet.tsx`) and sidebar labels (`Bilah samping`, `Buka atau tutup bilah samping` in `sidebar.tsx`). Added `aria-hidden="true"` on decorative icons in `dialog.tsx`, `sheet.tsx`, `sidebar.tsx`, `checkbox.tsx`, `password-input.tsx`, `user-menu-content.tsx`, `alert-error.tsx`, `two-factor-setup-modal.tsx`, and `settings/layout.tsx`. Added `aria-current="page"` in `settings/layout.tsx`.                                                                                                                                                                                                                                                                                                                                                                                                                       |
| A5  | Medium   | Global reduced-motion coverage and smooth-scrolling JS calls did not consistently honor `prefers-reduced-motion: reduce`.                                                                                                                                                                                                                                                             | Added global `@media (prefers-reduced-motion: reduce)` animation/transition/scroll-behavior overrides in `resources/css/app.css` and `matchMedia('(prefers-reduced-motion: reduce)')` guards on `scrollIntoView` in `two-factor-recovery-codes.tsx` and `admin/homepage-media/index.tsx`.                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| A6  | High     | Controlled Radix `Dialog` instances without `<DialogTrigger>` (`DialogContentModal`) prevented `FocusScope` auto-restoration and left `context.triggerRef` as `null`, dropping focus to `document.body` on close (including after HTTP 422 validation errors).                                                                                                                        | Added `useDialogReturnFocus` (`resources/js/hooks/use-dialog-return-focus.ts`) to capture the opening trigger DOM node (`event.currentTarget` / `document.activeElement`), preserve it across async validation responses and `FormErrorSummary` focus shifts, restore focus via `onCloseAutoFocus` when `isConnected`, and fall back to a connected primary action button or focusable `#admin-main-content` (`tabIndex={-1}` in `admin-layout.tsx`). Wired across all 7 admin CRUD modules, `ConfirmDialog`, `ManageTwoFactor`, and `TwoFactorSetupModal`.                                                                                                                                                                                                                                                                                                              |

## 3. Keyboard Navigation and Dialog Behavior

- **Public Navbar (`public-navbar.tsx`):**
    - Desktop nav uses semantic `<nav aria-label="Navigasi utama">` with `aria-current="page"`.
    - Mobile disclosure menu (`#public-mobile-navigation`) sets `aria-expanded` and `aria-controls`, moves focus to the first link (`Beranda`) when opened, closes on `Escape`, and returns focus to the toggle button (`verified in Chromium at 320px`). Non-modal disclosure intentionally avoids focus trapping.
    - Mobile search (`#public-mobile-search-dialog`) uses Radix `Dialog`, auto-focuses the search input on open, traps focus, closes on `Escape`/close button, and returns focus to the trigger (`verified in Chromium at 320px`).
- **Member Detail Modal (`member-detail-modal.tsx`) & Gallery Lightbox (`gallery-lightbox.tsx`):**
    - Built on Radix `Dialog` with focus trapping, `aria-haspopup="dialog"` triggers, `DialogTitle` + `DialogDescription`, `Escape` dismissal, `ArrowLeft`/`ArrowRight` navigation in lightbox, and `onCloseAutoFocus` focus restoration checking `returnFocusTo.isConnected` (`verified in Chromium at 1280px`).
- **Admin Sidebar & CRUD Dialogs (`admin-layout.tsx`, `confirm-dialog.tsx`, `form-error-summary.tsx`, `use-dialog-return-focus.ts`):**
    - Mobile sidebar uses Radix `Sheet` (`role="dialog"`), focuses inside on open, and returns focus to `[data-test="admin-mobile-menu-trigger"]` on close (`verified in Chromium at 320px`).
    - Failed form validation renders `FormErrorSummary` (`role="alert"`, `tabIndex={-1}`) and shifts focus to the summary (`verified in Chromium` across all 7 admin CRUD pages).
    - Controlled CRUD dialogs (`admin/divisions`, `admin/members`, `admin/news`, `admin/gallery`, `admin/pillars`, `admin/homepage-media`, `admin/finance`), `ConfirmDialog`, and `TwoFactorSetupModal` capture their opening trigger via `useDialogReturnFocus` and restore focus in `onCloseAutoFocus` (falling back to the page's primary create button or `#admin-main-content` if the trigger unmounted, e.g. after row deletion).
    - Re-verified in headless Chromium on `/admin/divisi` (create + 422 + `Batal`, create + 422 + `Escape`, valid create, row edit + `Batal`/`Escape`, row delete cancel + confirm fallback) and all 6 other CRUD modules (create + 422 + `Batal` and row edit + `Escape`): focus returned accurately to the original trigger or fallback (`PASS`).

## 4. Form Labeling, Validation, and Accessible Names

- Every audited input, select, textarea, and OTP field across auth, settings, and admin forms has a `<Label htmlFor>` or explicit `aria-label` (`#member-search`, navbar search, 2FA `InputOTP`).
- `getFieldErrorProps()` in `input-error.tsx` attaches `aria-invalid` and merges helper + error IDs into `aria-describedby` across admin CRUD forms (`divisions`, `members`, `news`, `gallery`, `pillars`, `homepage-media`, `finance`).
- Login (`login.tsx`), password confirmation (`confirm-password.tsx`), 2FA challenge (`two-factor-challenge.tsx`), profile (`profile.tsx`), and security (`security.tsx`, `two-factor-setup-modal.tsx`) all expose `aria-invalid`, `aria-describedby`, and `InputError` (`aria-live="polite"`).
- Icon-only buttons (`DialogClose`, `SheetClose`, `SidebarTrigger`, `GalleryLightbox` close/prev/next, `PublicNavbar` search/clear/menu/close, `PasswordInput` toggle, `MobileCardList` edit/delete, `TwoFactorSetupModal` copy) all have Indonesian `aria-label` or `sr-only` text, with `aria-hidden="true"` on their icons.

## 5. Touch-Target Measurements

- **CSS/Component guarantees:** Standard `Button` (`min-h-11` / `size-11`), `Input` (`h-11`), `SelectTrigger` (`h-11`), `SelectItem` (`min-h-11`), `InputOTPSlot` (`h-11 w-11`), `DropdownMenuItem` (`min-h-11`), `Pagination` links (`min-h-11 min-w-11`), `Checkbox` (`after:-inset-3.5` 44px hit box over 16px visual box).
- **Chromium CDP bounding-box audit (`getBoundingClientRect` across all visible `a, button, input, select, textarea`, excluding `sr-only` and `Checkbox` visual 16px box with 44px `::after` hit area):**
    - Public routes (`/`, `/divisi`, `/anggota`, `/berita`, `/galeri`, `/login`, `/tidak-ditemukan-404`) across `320, 360, 375, 390, 768, 1024, 1280`: **0 controls below 44px**.
    - Admin & settings routes (`/admin`, `/admin/divisi`, `/admin/anggota`, `/admin/berita`, `/admin/galeri`, `/admin/pilar`, `/admin/beranda-media`, `/admin/dana-osis`, `/pengaturan/profil`, `/pengaturan/keamanan`) across `320, 768, 1280`: **0 controls below 44px**.
    - `admin/dana-osis` modal transaction-type buttons measured `44px` height; `two-factor-challenge` mode-toggle button measured `44px` height.

## 6. Contrast Ratios (Calculated sRGB WCAG 2.1)

| Foreground / Background Pair                                                           | Ratio   | WCAG 2.1 AA Target | Status                           |
| -------------------------------------------------------------------------------------- | ------- | ------------------ | -------------------------------- |
| `#0f172a` (`ink`) on `#ffffff`                                                         | 17.85:1 | 4.5:1              | PASS                             |
| `#475569` (`slate-600`) on `#ffffff`                                                   | 7.58:1  | 4.5:1              | PASS                             |
| `#475569` (`slate-600`) on `#f4f6f9` (`surface`)                                       | 7.00:1  | 4.5:1              | PASS                             |
| `#475569` (`slate-600`) on `#f8fafc`                                                   | 7.24:1  | 4.5:1              | PASS                             |
| `#64748b` (`slate-500` / `ink-muted`) on `#ffffff`                                     | 4.76:1  | 4.5:1              | PASS                             |
| `#64748b` (`ink-muted`) on `#f4f6f9` (`surface`, replaced by `slate-600` on `surface`) | 4.40:1  | 4.5:1              | PASS (mitigated via `slate-600`) |
| `#0066ff` (`brand`) on `#ffffff`                                                       | 4.83:1  | 4.5:1              | PASS                             |
| `#ffffff` on `#0066ff` (`brand`)                                                       | 4.83:1  | 4.5:1              | PASS                             |
| `#0052cc` (`brand-hover`) on `#eff6ff` (`brand-soft`)                                  | 6.27:1  | 4.5:1              | PASS                             |
| `#047857` (`emerald-700`) on `#ffffff`                                                 | 5.48:1  | 4.5:1              | PASS                             |
| `#047857` (`emerald-700`) on `#ecfdf5` (`emerald-50`)                                  | 5.21:1  | 4.5:1              | PASS                             |
| `#e11d48` (`rose-600`) on `#ffffff`                                                    | 4.70:1  | 4.5:1              | PASS                             |
| `#dc2626` (`red-600`) on `#ffffff`                                                     | 4.83:1  | 4.5:1              | PASS                             |
| `#94a3b8` (`slate-400`) on `#11151c` (`bg-footer`)                                     | 7.14:1  | 4.5:1              | PASS                             |
| `#cbd5e1` (`slate-300`) on `#1e293b` (`slate-800` lightbox)                            | 9.85:1  | 4.5:1              | PASS                             |
| `#94a3b8` (`slate-400`) on `#0f172a` (`slate-900`)                                     | 6.96:1  | 4.5:1              | PASS                             |
| `oklch(0.45 0 0)` (`--muted-foreground`) on `oklch(0.97 0 0)` (`--muted`)              | ~6.9:1  | 4.5:1              | PASS                             |
| `oklch(0.62 0 0)` (`--input` border) on `#ffffff`                                      | ~3.68:1 | 3:1 (UI boundary)  | PASS                             |

## 7. Reduced-Motion Verification

- **CSS (`resources/css/app.css`):** `@media (prefers-reduced-motion: reduce)` sets `animation-duration: 0.01ms !important`, `animation-iteration-count: 1 !important`, `transition-duration: 0.01ms !important`, and `scroll-behavior: auto !important`.
- **JavaScript (`fade-up.tsx`, `two-factor-recovery-codes.tsx`, `admin/homepage-media/index.tsx`):** `window.matchMedia('(prefers-reduced-motion: reduce)').matches` immediately reveals `FadeUp` content without waiting for `IntersectionObserver`, and switches `scrollIntoView` to `behavior: 'auto'`.
- **Chromium CDP check:** Emulating `prefers-reduced-motion: reduce` returned `matchMedia === true`, `html` `scrollBehavior: "auto"`, and `transitionDuration: "1e-05s"` on interactive controls. Essential state feedback (`aria-busy`, `Spinner`, `role="status"` text) remains visible.

## 8. Responsive Viewport Results

Verified in headless Chromium across `320px`, `360px`, `375px`, `390px`, `768px`, `1024px`, and `1280px` (public/auth/error) and `320px`, `768px`, and `1280px` (admin/settings):

- **320px:** `scrollWidth === 320` (`overflow: false`) on every tested public, auth, error, admin, and settings page. Mobile search dialog width measured `319px` within `320px` viewport.
- **360px / 375px / 390px:** `scrollWidth === innerWidth` (`overflow: false`) on every tested page.
- **768px / 1024px / 1280px:** `scrollWidth <= innerWidth` (`overflow: false`) on every tested page.

## 9. Tooling Availability

- **Available:** Chromium `150.0.7871.181` (`/usr/bin/chromium`), Firefox (`/usr/bin/firefox`), Vitest `v5.1.1` (`vp test`), `@testing-library/dom`, `@testing-library/user-event`, Pest v5.
- **Unavailable (not installed):** `playwright`, `axe-core`, browser-based screen readers.

## 10. Manual and Automated Verification Checklist

| Check                                                    | Method                         | Status       | Notes                                                                                                                                                                                                                                                                                         |
| -------------------------------------------------------- | ------------------------------ | ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Public pages overflow (320px–1280px)                     | Chromium CDP                   | PASS         | `scrollWidth <= innerWidth` on all 7 routes x 7 viewports.                                                                                                                                                                                                                                    |
| Admin & settings overflow (320px, 768px, 1280px)         | Chromium CDP                   | PASS         | `scrollWidth <= innerWidth` on all 10 routes x 3 viewports.                                                                                                                                                                                                                                   |
| Touch target dimensions (>= 44px)                        | Chromium CDP + Source          | PASS         | 0 controls < 44px across tested viewports (checkbox uses 44px `::after` hit target).                                                                                                                                                                                                          |
| Public navbar mobile menu & search keyboard flow         | Chromium CDP                   | PASS         | Focus entry, `Escape`, close, and trigger focus return verified at 320px.                                                                                                                                                                                                                     |
| Member detail modal & Gallery lightbox keyboard flow     | Chromium CDP                   | PASS         | Focus inside dialog, arrow key navigation, close, and trigger focus return verified.                                                                                                                                                                                                          |
| Admin mobile sidebar drawer                              | Chromium CDP                   | PASS         | Focus entry, close, and trigger focus return verified at 320px.                                                                                                                                                                                                                               |
| Form validation summary & error associations             | Chromium CDP + Vitest + Source | PASS         | `FormErrorSummary` receives focus on 422; `aria-invalid` & `aria-describedby` verified.                                                                                                                                                                                                       |
| Controlled CRUD dialog focus return after 422 submit     | Chromium CDP                   | PASS         | Verified across all 7 admin CRUD modules (`/admin/divisi` + `dana-osis`, `anggota`, `berita`, `galeri`, `pilar`, `beranda-media`): focus enters dialog, moves to `FormErrorSummary` on 422, and returns to exact opening trigger on `Batal` or `Escape` (and to fallback after row deletion). |
| Contrast ratios (WCAG 2.1 AA pairs)                      | sRGB Calculation + Source      | PASS         | Mitigated `slate-400`, `emerald-600`, `ink-muted` on `surface`, `brand` on `brand-soft`, and `--muted-foreground`.                                                                                                                                                                            |
| Reduced motion preference                                | Chromium CDP + Source          | PASS         | Verified `transitionDuration: 1e-05s` and `scrollBehavior: auto`.                                                                                                                                                                                                                             |
| Two-factor challenge accessible names & mode toggle      | Chromium CDP + Source          | PASS         | Verified OTP `aria-label`, `Kode pemulihan` label, and 44px toggle target.                                                                                                                                                                                                                    |
| Automated `axe-core` audit                               | Unavailable                    | NOT VERIFIED | `axe-core` is not installed in repository dependencies.                                                                                                                                                                                                                                       |
| Screen reader (NVDA/JAWS/VoiceOver/TalkBack) walkthrough | Manual AT                      | NOT VERIFIED | Requires human screen-reader verification.                                                                                                                                                                                                                                                    |
| Live physical touch-device & Firefox visual check        | Manual Device/Browser          | NOT VERIFIED | Verified in headless Chromium only; physical device & Firefox visual pass pending.                                                                                                                                                                                                            |
