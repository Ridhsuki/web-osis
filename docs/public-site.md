# Public website layout and design system

The public website shares one layout, one set of design tokens, and a small set of
reusable primitives. Admin, authentication, and account settings screens keep their
existing layouts.

## Layout structure

- `resources/js/layouts/public-layout.tsx` provides the public shell:
  skip link, sticky header, `<main id="main-content">`, and footer.
- `resources/js/components/public-navbar.tsx` renders the brand mark, desktop
  navigation, and the mobile drawer.
- `resources/js/components/public-footer.tsx` renders organization identity,
  grouped navigation, and the copyright line.
- `resources/js/lib/public-navigation.ts` is the single source for public labels
  and canonical paths.

`resources/js/app.tsx` maps page names to layouts:

| Page name prefix | Layout                        |
| ---------------- | ----------------------------- |
| `auth/`          | `AuthLayout`                  |
| `settings/`      | `[AppLayout, SettingsLayout]` |
| `admin/`         | `AppLayout`                   |
| everything else  | `PublicLayout` (public pages) |

New public pages in issues #25-#29 therefore inherit the shared layout by default.
Admin and authentication screens are never wrapped by the public layout.

The navigation exposes the canonical public paths approved in the backlog: `/`,
`/divisi`, `/anggota`, `/berita`, and `/galeri`. Those pages are implemented by
issues #25-#29; no placeholder controllers or pages are created here. The public
layout does not include admin navigation.

### Mobile navigation

The menu toggle is a real `<button>` with `aria-expanded`, `aria-controls`, and a
label that changes with the state. Opening the drawer moves focus to the first
link. Escape closes the drawer and returns focus to the toggle. Navigation closes
the drawer on click and on route change. Visible focus rings are kept on all
interactive elements, and the drawer is removed from the tab order when closed.

## Typography and local fonts

Inter is the body font and Plus Jakarta Sans is the display font. Both are
self-hosted variable WOFF2 files served from `public/fonts`; there is no Google
Fonts or Bunny Fonts runtime dependency.

| Font              | File                                                            | License                                                |
| ----------------- | --------------------------------------------------------------- | ------------------------------------------------------ |
| Inter             | `public/fonts/inter/InterVariable.woff2`                        | `public/fonts/inter/LICENSE.txt` (SIL OFL 1.1)         |
| Plus Jakarta Sans | `public/fonts/plus-jakarta-sans/PlusJakartaSans-Variable.woff2` | `public/fonts/plus-jakarta-sans/OFL.txt` (SIL OFL 1.1) |

Sources: the official Inter 4.1 release (`rsms/inter`) and the official Plus Jakarta
Sans 2.7.1 release (`tokotype/PlusJakartaSans`). The Plus Jakarta Sans variable TTF
was compressed to WOFF2 without subsetting, so the license text travels with the
font. `resources/css/app.css` declares both faces with `font-display: swap`.

`resources/views/app.blade.php` preloads only the body font,
`/fonts/inter/InterVariable.woff2`, which is the exact file referenced by the Inter
`@font-face` declaration.

## Tailwind design tokens

Tokens live in the `@theme` block of `resources/css/app.css`. Use the semantic
utilities instead of repeating hex values.

| Token                 | Utility examples         | Value     |
| --------------------- | ------------------------ | --------- |
| `--color-brand`       | `bg-brand`, `text-brand` | `#0066FF` |
| `--color-brand-hover` | `hover:bg-brand-hover`   | `#0052CC` |
| `--color-brand-soft`  | `bg-brand-soft`          | `#EFF6FF` |
| `--color-surface`     | `bg-surface`             | `#F4F6F9` |
| `--color-ink`         | `text-ink`               | `#0F172A` |
| `--color-ink-muted`   | `text-ink-muted`         | `#64748B` |
| `--color-footer`      | `bg-footer`              | `#11151C` |

`--font-sans` maps to Inter and `--font-display` maps to Plus Jakarta Sans. Existing
shadcn-style tokens stay in place so login and settings styling is unchanged. There
is no dark mode or appearance switching.

## Reusable primitives

- `FadeUp` (`components/fade-up.tsx`): scroll-triggered entrance animation with an
  optional delay. It skips the observer and applies static utilities when the user
  prefers reduced motion.
- `SmartImage` (`components/smart-image.tsx`): requires meaningful `alt` text and
  falls back to the local `public/images/image-placeholder.svg` asset. If the
  fallback also fails, it does not retry, so no loop is possible.
- `SectionHeading` (`components/section-heading.tsx`): section title, optional
  eyebrow and description, rendered as `h2` by default or `h3` for nested sections.
- `PageHeading` (`components/page-heading.tsx`): page-level `h1` with optional
  description, eyebrow, and actions.

## Reduced motion

`FadeUp` checks `prefers-reduced-motion: reduce` before starting the observer and
adds `motion-reduce:transition-none` plus static opacity/transform utilities. The
content stays visible even when the observer never runs. Global smooth scrolling is
also disabled under the same media query in `resources/css/app.css`.
