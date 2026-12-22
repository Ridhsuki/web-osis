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
| `errors/`        | `ErrorLayout`                 |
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
  optional delay. Pass `immediate` for above-the-fold content so it paints without
  waiting for hydration or `IntersectionObserver`. It skips the observer and
  applies static utilities when the user prefers reduced motion.
- `SmartImage` (`components/smart-image.tsx`): requires meaningful `alt` text,
  emits fallback `width`/`height` attributes to prevent layout shift, defaults to
  `loading="lazy"` for below-the-fold images, and falls back to the local
  `public/images/image-placeholder.svg` asset. If the fallback also fails, it does
  not retry, so no loop is possible.
- `SectionHeading` (`components/section-heading.tsx`): section title, optional
  eyebrow and description, rendered as `h2` by default or `h3` for nested sections.
- `PageHeading` (`components/page-heading.tsx`): page-level `h1` with optional
  description, eyebrow, and actions.

## Beranda page

`GET /` (route name `home`) is served by `HomeController`, which renders the
`home` Inertia page inside `PublicLayout`. The controller reads the domain tables
directly and does not add a repository layer.

The public props are stable and deliberately small:

| Prop              | Shape                                                                                                  |
| ----------------- | ------------------------------------------------------------------------------------------------------ |
| `media`           | `{ hero, banner }`, each `{ title, image_url, is_placeholder }` from `ResolveActiveHomepageMedia`      |
| `statistics`      | `{ members, divisions }` database counts                                                               |
| `pillars`         | `{ id, title, description, avatar_url }` ordered by `sort_order`, then `id`                            |
| `divisions`       | `{ id, name, sort_order, members_count }` ordered by `sort_order`, then `id`                           |
| `featuredMembers` | `{ id, name, gender, gender_label, photo_url, division_name }`, four oldest members (prototype rule)   |
| `latestNews`      | `{ id, title, slug, excerpt, published_date, published_date_label, image_url }`, three newest articles |
| `latestGallery`   | `{ id, title, description, image_url }`, four newest gallery items                                     |

Ordering and limits are applied in SQL. Division member totals use `withCount`,
featured members eager load only `division:id,name`, and every list is limited, so
the query count stays constant as rows are added. Image payloads use the model URL
accessors, which fall back to `public/images/image-placeholder.svg`; finance
transactions and administrator data are never part of the payload.

Each list section renders an Indonesian empty state, and empty hero or banner slots
fall back to the local placeholder, so the page works on an empty database. The
full Divisi experience is implemented by issue #26. The Anggota, Berita, and
Galeri pages remain in issues #27-#29; the homepage only links to their approved
public paths.

## Divisi page

`GET /divisi` (route name `divisions.index`) is served by `DivisionController`,
which renders the `divisions` Inertia page inside `PublicLayout`. The controller
queries the domain tables directly and adds no service or repository layer.

Ordering is deterministic and matches the prototype:

- Divisions are ordered by `sort_order`, then `id` for ties.
- Members are eager loaded per division and ordered by `id`, the prototype seed
  order. The member query selects only `id`, `division_id`, `name`, `gender`,
  `photo_path`, `vision_mission`, and `created_at`.

The division list paginates at 6 divisions per page through the `page` query
parameter. Members are eager loaded only for the divisions on the current page. A
`page` value beyond the last page redirects to the final page, matching the Anggota,
Berita, and Galeri behavior.

The page payload is an explicit array:

| Prop         | Shape                                                                                                                                                                  |
| ------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `divisions`  | `{ id, name, sort_order, members }[]`, each member as `{ id, division_id, name, gender, gender_label, photo_url, vision_mission, division_name, registered_at_label }` |
| `pagination` | `{ current_page, last_page, per_page, total, from, to, links }` where links are `{ label, url, active }`                                                               |

`gender` is the enum backing value (`male` or `female`) and `gender_label` is the
Indonesian display label (`Ikhwan` or `Akhwat`). `photo_url` uses the public
`Member::photo_url` accessor, so absent or missing files fall back to
`/images/image-placeholder.svg`. The payload never includes `photo_path`, finance
transactions, or administrator data. Members are eager loaded in one query, so the
query count stays constant as divisions and members grow.

Each division renders as a section with its `sort_order` marker, member count, and
member cards. A division without members renders the Indonesian empty state
"Belum ada anggota terdaftar pada divisi ini.", and an empty database renders
"Belum ada data divisi yang ditambahkan.". `FadeUp` keeps the entrance animation
reduced-motion aware. Pagination controls render only when `last_page > 1`, use
accessible Inertia links with `aria-current="page"`, and report the current page and
total divisions. Each division still renders its complete roster; `/anggota` with
the `division_id` filter is the paginated directory view for a single division.

### Reusable member components

- `MemberCard` (`components/member-card.tsx`) accepts
  `{ member: PublicMember, onSelect: (member, trigger) => void, variant?: 'compact' | 'grid', className? }`.
  The default `grid` variant is the large directory card for issue #27. The
  `compact` variant is the horizontal card used on `/divisi`. Both render a real
  `<button type="button">` with `aria-haspopup="dialog"`, a meaningful image `alt`,
  the Indonesian gender label, and no filter or search state. `onSelect` receives
  the clicked button so the page can restore focus to it.
- `MemberDetailModal` (`components/member-detail-modal.tsx`) accepts
  `{ member: PublicMember | null, onClose, returnFocusTo? }` and renders the shared
  Radix dialog. Radix supplies focus trapping and Escape to close. The page stores
  the clicked card and passes it as `returnFocusTo`; `onCloseAutoFocus` returns
  focus to that card because the dialog has no Radix trigger. The modal shows the
  division, gender, name, full vision/mission text, photo, and registration date.
  The shared dialog close label is localized to `Tutup`.

`PublicMember` is defined in `resources/js/types/member.ts` and re-exported from
`resources/js/types`. Issue #27 reuses the same payload type, `MemberCard` with the
default `grid` variant, and `MemberDetailModal` with a single selected member state
and the clicked card as `returnFocusTo`; it does not duplicate the card or modal
markup.

## Anggota page

`GET /anggota` (route name `members.index`) is served by `MemberController`, which
renders the `members` Inertia page inside `PublicLayout`. The controller queries
the domain tables directly and adds no service or repository layer.

### Filters and search

All filtering happens in SQL. The supported query parameters are:

| Parameter     | Meaning                                                                                   |
| ------------- | ----------------------------------------------------------------------------------------- |
| `division_id` | Existing division ID; invalid, zero, negative, or arrays are ignored                      |
| `gender`      | `male` (`Ikhwan`) or `female` (`Akhwat`); other values are ignored                        |
| `q`           | Trimmed search over `members.name` and `members.vision_mission`, capped at 100 characters |
| `page`        | Pagination page                                                                           |

Division, gender, and search combine with AND semantics. The search's name and
vision/mission conditions stay grouped in their own OR clause. User wildcards `%`,
`_`, and the explicit escape character `!` are escaped, and the query uses
`LIKE ? ESCAPE '!'` with bound parameters so the three values match literally on
the verified database targets SQLite and MySQL 8.4. Search normalizes the term to lowercase and compares it
against `LOWER(...)` so matching is case-insensitive on both verified engines.

Invalid filter values are ignored instead of rejected: the page still renders, the
invalid value never becomes an active filter, and it is not forwarded to pagination
links. Only normalized `division_id`, `gender`, and `q` values are appended to the
paginator.

The page returns the normalized active filters in `filters`
(`{ division_id: number | null, gender: 'male' | 'female' | null, q: string | null }`),
so the UI always reflects the filters the server actually applied.

### Payload and pagination

| Prop            | Shape                                                                                                    |
| --------------- | -------------------------------------------------------------------------------------------------------- |
| `members`       | `PublicMember[]` for the current page, ordered by `id` (prototype seed order)                            |
| `divisions`     | `{ id, name }[]` ordered by `sort_order`, then `id`                                                      |
| `filters`       | `{ division_id, gender, q }` normalized values                                                           |
| `pagination`    | `{ current_page, last_page, per_page, total, from, to, links }` where links are `{ label, url, active }` |
| `total_members` | Unfiltered member count used by the "Semua" pill and the empty-state branch                              |

The directory paginates at 12 members per page, the four-column grid times three
rows. `pagination.total` is the filtered total, so the result count reflects the
current filters rather than only the rendered page. A `page` value beyond the last
page redirects to the last valid page with the normalized filters preserved instead
of rendering a misleading empty state. `Member::query()->with('division:id,name')`
eager loads the division and the member query selects only the public columns, so
the query count stays constant as the directory grows.

The payload reuses the `PublicMember` shape from `/divisi`, including `photo_url`,
`gender_label`, `division_name`, and `registered_at_label`. `photo_path`, finance
transactions, and administrator data are never exposed.

### Interface behavior

- The layout follows the prototype: the "Direktori Pengurus" eyebrow, the
  "Profil Anggota Organisasi" heading, the search field, the division pill row
  with the unfiltered "Semua (n)" count, the three-way gender switch
  (Semua/Ikhwan/Akhwat), the four-column member card grid, and the filtered empty
  state copy.
- Filter pills and gender buttons are real buttons with `aria-pressed`. Clicking one
  navigates with Inertia GET, preserves the other valid filters, drops `page`, and
  updates only the canonical `/anggota` query string, so a copied URL reproduces
  the same filtered results.
- Search submits to the server after a short debounce and on form submit. The search
  input has an accessible label, submits only when the normalized value changes, and
  preserves the division and gender filters.
- The result count reads "Menampilkan a–b dari n anggota" and is announced through
  `aria-live="polite"`. Changing any filter resets pagination because the generated
  query never includes an existing `page` value.
- A "Reset Filter" control appears in the result row and in the filtered empty
  state. Reset navigates to `/anggota` without filters or pagination.
- Two empty states are distinguished: an empty database shows "Belum ada anggota
  yang terdaftar", while filters without matches show "Tidak ada anggota yang
  sesuai filter" plus the reset control.
- Pagination renders previous/next and page pills from the normalized paginator
  links. It only appears when there is more than one page.
- `FadeUp` mirrors the prototype's entrance animation and respects reduced motion.
  The grid switches from one column to two at `sm` and four at `lg`.

### Prototype differences

The local `front-end/` prototype filters an in-memory mock list, so it has no
pagination and no result-count line. This implementation keeps the same visuals and
interactions but paginates on the server at 12 members per page, adds the result
count required by issue #27, and adds a reset control in the result row in addition
to the prototype's empty-state reset. The prototype's custom page-enter animation is
expressed with the existing `FadeUp` primitive, because the public design system does
not define a separate page-enter animation.

## Berita pages

The public news section is served by `NewsArticleController` inside `PublicLayout`
across two routes:

- `GET /berita` (`news.index`) renders `resources/js/pages/news/index.tsx`.
- `GET /berita/{slug}` (`news.show`) renders `resources/js/pages/news/show.tsx`.

### Index listing and pagination

`NewsArticleController::index` queries `news_articles` directly in SQL, ordering by
`published_date` descending with `id` descending as a deterministic tie-breaker. It
paginates server-side at exactly 4 articles per page (`page` query parameter) and
selects only the columns required to build the public card payload (`id`, `title`,
`slug`, `content`, `image_path`, `published_date`).

Each index card exposes `{ id, title, slug, excerpt, published_date, image_url }`.
Excerpts are derived from plain-text `content` using `Str::limit(Str::squish(...), 180)`,
so full article bodies and `image_path` are never returned in the index payload.
Out-of-range `page` values redirect to the last valid page.

Pagination controls render only when `last_page > 1`, using accessible `<Link>`
controls, `aria-current="page"`, and previous/next navigation. An empty database
renders the Indonesian empty state "Belum ada berita yang dipublikasikan".

### Detail view and slug route binding

`GET /berita/{slug}` reuses the `NewsArticle` slug route binding registered in
`AppServiceProvider` (`Route::model('slug', NewsArticle::class)`) together with
`NewsArticle::getRouteKeyName()` and `NewsArticle::resolveRouteBinding()` (which
normalizes incoming slugs to lowercase and rejects non-string or empty values). Unknown
slugs and numeric article IDs return Laravel's standard 404 response.

The detail payload exposes `{ id, title, slug, content, published_date, image_url }`
without `image_path`. The page renders a direct `<Link>` back to `/berita` ("Kembali
ke Daftar Berita"), the cover image, title, publication date, plain-text body, and
related articles.

### Related articles

`NewsArticle` has no category or tag columns, so related articles follow the prototype
rule: select up to two of the newest other articles (`whereKeyNot($article->id)`),
ordered by `published_date` descending and `id` descending. Related items use the same
public card payload shape as the index. When only one other article exists, one item
is returned; when no other articles exist, the "Artikel Lainnya" section is omitted.

### Indonesian dates, plain-text body, and images

- **Indonesian dates:** Laravel passes normalized `YYYY-MM-DD` strings for
  `published_date`. `formatIndonesianDate` (`resources/js/lib/format-date.ts`) parses
  date-only strings in UTC and formats them with `Intl.DateTimeFormat('id-ID', ...)`
  (`day: 'numeric'`, `month: 'long'`, `year: 'numeric'`, `timeZone: 'UTC'`) across
  index cards, the detail header, and related cards so client timezones never shift
  dates.
- **Plain-text body:** `article.content` is rendered directly as React text inside a
  container with `whitespace-pre-line`. Line breaks and blank paragraphs are preserved
  verbatim, and HTML-like strings such as `<script>` or `<strong>` render as literal
  text without `dangerouslySetInnerHTML` or HTML parsing.
- **Images:** Both index and detail payloads resolve `image_url` through
  `NewsArticle::image_url` (`ResolveImageUrl`), falling back to
  `/images/image-placeholder.svg` when `image_path` is absent or missing from the
  public disk. `SmartImage` provides the client-side fallback and meaningful `alt`
  text.

## Galeri page and lightbox

`GET /galeri` (route name `gallery.index`) is served by `GalleryController`, which
renders the `gallery/index` Inertia page inside `PublicLayout`.

### Query, ordering, and pagination

`GalleryController` queries `gallery_items` directly in SQL, ordering by `created_at`
descending with `id` descending as a deterministic tie-breaker (using the
`(created_at, id)` index). It paginates server-side at exactly 12 items per page via
the `page` query parameter and selects only `id`, `title`, `image_path`, and
`description`. Out-of-range `page` values redirect to the last valid page.

Each item exposes `{ id, title, description, image_url, alt }` without exposing the
internal `image_path` column or timestamps. Pagination controls render only when
`last_page > 1`, using accessible `<Link>` controls, `aria-current="page"`, and
previous/next links. An empty gallery renders the Indonesian empty state
"Belum ada foto dokumentasi di galeri".

### Image resolution and alt text

- `image_url` resolves through `GalleryItem::image_url` (`ResolveImageUrl`), falling
  back to `/images/image-placeholder.svg` when the image file is absent or missing
  from the `public` disk.
- Grid thumbnails render with `SmartImage`; the first card loads eagerly with
  `fetchpriority="high"`, remaining cards use `loading="lazy"`, and the active
  lightbox image uses `loading="eager"`.
- `alt` is derived by normalizing `title` (`Str::squish($item->title)`), with a
  fallback to `"Foto dokumentasi kegiatan OSIS"` if the title is blank.

### Grid and lightbox behavior

- **Responsive grid:** Mirrors the prototype (`1` column on mobile, `2` at `sm`, `3`
  at `lg`) with `4:3` image cards and `FadeUp` entrance animations that respect
  `prefers-reduced-motion`. Each thumbnail uses an overlay `<button type="button">`
  with `aria-haspopup="dialog"` and an accessible name so no block-level elements are
  nested inside a button.
- **Accessible lightbox:** `GalleryLightbox` (`components/gallery-lightbox.tsx`) wraps
  the shared Radix `Dialog` (`components/ui/dialog.tsx`). Radix provides focus
  trapping (`Tab`/`Shift+Tab`), `Escape` to close, background inerting, and scroll
  locking. Opening a thumbnail stores its button element and restores focus to that
  exact button on close via `onCloseAutoFocus`.
- **Previous/next and keyboard navigation:** Matches the prototype's wraparound
  behavior across the items on the current paginated page (moving past the last item
  wraps to the first, and moving before the first wraps to the last). When only one
  item exists on the page, previous/next controls are omitted. `ArrowLeft` and
  `ArrowRight` keys navigate between photos while the lightbox is open without
  scrolling the page. Lightbox transitions respect `prefers-reduced-motion`.

## Global navbar search

`PublicNavbar` (`resources/js/components/public-navbar.tsx`) provides live global
search across divisions, members, and news articles using a single shared Inertia
prop (`publicSearch`), without issuing per-keystroke HTTP requests or adding a
separate search endpoint.

### Shared Inertia prop architecture & database query strategy

- `BuildPublicSearchIndex` (`app/Actions/Search/BuildPublicSearchIndex.php`) builds
  the index in **1 SQL query** using `UNION ALL` across `divisions`, `members`, and
  `news_articles` via `DB::table(...)`, avoiding Eloquent model hydration and N+1
  queries.
- `HandleInertiaRequests` (`app/Http/Middleware/HandleInertiaRequests.php`) shares
  `publicSearch` only on public routes (`home`, `divisions.index`, `members.index`,
  `news.index`, `news.show`, `gallery.index`) through a lazy Inertia closure
  (`fn (): array => ...`). Admin, authentication, and settings pages never query or
  receive the search index, and redirects or partial reloads that exclude
  `publicSearch` skip evaluation.
- Ordering matches the public pages: divisions by `sort_order` ascending then `id`,
  members by `id` ascending, and news articles by `published_date` descending then
  `id` descending.
- Payload fields exclude private or internal data (`photo_path`, `image_path`,
  emails, finance records, and admin data). For members and news, normalized
  public full-text matching text is stored in a search-only `search_text` field
  (`vision_mission` for members, `content` for news) that is never rendered in
  search result items:

| Group       | Fields                                                          | Navigation target            |
| ----------- | --------------------------------------------------------------- | ---------------------------- |
| `divisions` | `id`, `name`, `url`                                             | `/divisi?page=N#divisi-{id}` |
| `members`   | `id`, `name`, `gender_label`, `photo_url`, `url`, `search_text` | `/anggota?q={member.name}`   |
| `news`      | `id`, `title`, `slug`, `url`, `search_text`                     | `/berita/{slug}`             |

Division anchors are page-aware because the public Divisi page paginates at 6
divisions per page. Divisions on the first page link to `/divisi#divisi-{id}`;
later divisions link to `/divisi?page=N#divisi-{id}` using their ordered rank.

`Divisions` (`resources/js/pages/divisions.tsx`) exposes `id="divisi-{id}"` with
`scroll-mt-24` on each division section so hash links land cleanly below the sticky
navbar. Member `photo_url` resolves through `ResolveImageUrl` with the local
placeholder fallback.

### Matching, grouping, and per-group limits

`filterPublicSearchIndex` (`resources/js/lib/public-search.ts`) runs locally on the
client for both desktop and mobile search:

- **Normalization:** trims leading and trailing whitespace and matches
  case-insensitively (`toLowerCase().includes(...)`). Empty/whitespace-only queries
  return no results and do not open arbitrary results.
- **Matched fields:**
    - **Divisi:** division `name`.
    - **Anggota:** member `name`, `search_text` (normalized `vision_mission`), and
      gender (`gender_label` substring match for `Ikhwan`/`Akhwat`, plus exact
      `male`/`female` mapping).
    - **Berita:** news `title` and `search_text` (normalized article `content`).
- **Group order and limits:** matches the full index first, then caps results to
  **3** divisions (`Divisi`), **4** members (`Anggota`), and **3** news articles
  (`Berita`). Empty groups are hidden.
- **No-results state:** displays `Tidak ditemukan hasil untuk "{query}"` when no
  group has a match.

### Desktop interaction, mobile drawer, and accessibility

- **Desktop & tablet (`md+`):** an inline pill search input sits in the navbar and
  opens a positioned popover below the input when focused with a non-empty query.
  Clicking outside, moving focus outside the search container, pressing `Escape`,
  selecting a result link, or navigating clears/closes the popover cleanly.
- **Mobile (`< md`):** a dedicated search icon button (`aria-haspopup="dialog"`,
  `aria-controls="public-mobile-search-dialog"`) opens a top-anchored Radix `Dialog`
  drawer containing an immediately focused input, clear button, and scrollable
  grouped results (`PublicSearchResults`). Radix handles modal focus trapping,
  background inerting, and `Escape` to close; closing restores focus to the mobile
  search trigger button.
- **Keyboard & screen readers:** all search triggers, clear buttons, and result
  `<Link>` targets are keyboard-reachable with visible focus rings. A single polite
  live region (`role="status"` + `aria-live="polite"`, debounced by 180ms) announces
  the total matching result count (and truncated display count when limits apply) or
  no-results state without flooding screen readers during fast typing.

### Measured payload size & scaling threshold

Measured against the seeded representative demo dataset (4 divisions, 8 members,
5 news articles — **17 total entities**):

- **Database queries:** **1** `UNION ALL` query per public full-page Inertia response.
- **Serialized `publicSearch` payload:** **6,967 bytes** (~6.8 KB uncompressed).
- **Index build time (single local SQLite in-memory sample):** ~1.93 ms (`ResolveImageUrl`
  filesystem checks across all 8 members accounted for ~0.05 ms).

**Threshold for moving to server-side search:** migrate from the shared Inertia
`publicSearch` prop to a debounced server-side search endpoint (`GET /cari?q=...` or
equivalent returning `LIMIT 3/4/3` per group) when any of the following triggers is
reached:

1. **Entity count:** total searchable records (divisions + members + news) exceed
   **500 entities**.
2. **Serialized transfer size:** `publicSearch` exceeds **64 KB** uncompressed JSON
   per public navigation (with full-text `search_text` averaging ~410 bytes/entity on
   the demo dataset, this trigger is reached at ~155–160 entities if article bodies
   stay comparable in length).
3. **Latency:** index construction exceeds **25 ms** p95 on the production database
   or client-side filtering exceeds a 16 ms frame budget.

## Loading, empty, and error states

Issue #31 adds the public loading, empty, and error behavior without changing the
existing public page designs.

### Empty-state audit

The list empty states were introduced by issues #25-#29. Issue #31 reuses them and
does not duplicate the markup.

| Page       | Empty state                                                                                                                                                                       | Recovery                                  |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------- |
| `/`        | "Pilar organisasi belum ditambahkan.", "Data divisi belum tersedia.", "Profil pengurus belum tersedia.", "Belum ada berita yang dipublikasikan.", "Belum ada dokumentasi galeri." | Section links to the matching public page |
| `/divisi`  | "Belum ada data divisi yang ditambahkan." and "Belum ada anggota terdaftar pada divisi ini."                                                                                      | Navbar and footer navigation              |
| `/anggota` | "Belum ada anggota yang terdaftar" for an empty database; "Tidak ada anggota yang sesuai filter" when filters have no match                                                       | "Reset Filter" clears the canonical query |
| `/berita`  | "Belum ada berita yang dipublikasikan"                                                                                                                                            | Navbar and footer navigation              |
| `/galeri`  | "Belum ada foto dokumentasi di galeri"                                                                                                                                            | Navbar and footer navigation              |

The states use the same dashed border, slate icon, and Indonesian copy style. A
search result without matches is distinguished from a failed request and from a
loading state.

### Error page architecture

`resources/js/pages/errors/error.tsx` is one reusable page with a `status` prop. It
renders the heading, description, and recovery action for `403`, `404`, `419`, and
`500`, with a `500` fallback for an unexpected status. It follows the existing
brand tokens, fonts, and focus-ring conventions; it has no animation and keeps
`prefers-reduced-motion` neutral.

`resources/js/layouts/error-layout.tsx` is a small dedicated shell: brand link,
"Beranda" link, skip link, `<main id="main-content">`, and copyright line. It
deliberately does not render `PublicNavbar`, `PublicFooter`, or the search index,
because an error response may arrive with incomplete shared data or a failed
database connection. The layout still works when no shared props are available.

`bootstrap/app.php` registers `Inertia::handleExceptionsUsing()` from the installed
Inertia v3 package. For `403`, `404`, `419`, and `500` HTML responses outside
`admin/*`, `settings/*`, and `api/*`, it renders `errors/error` and copies the
original status code onto the response. All other responses are left untouched:

- `expectsJson()` requests keep Laravel's JSON error response.
- Admin, settings, and API routes keep their native error handling.
- Redirects such as the guest `/login` redirect are not rewritten.
- `404` route-model binding failures, including unknown `/berita/{slug}` values,
  use the same styled page.
- The page never renders exception messages, stack traces, SQL, file paths, or
  environment values. The response is built from the status code only.

Direct browser navigation receives the Inertia root view with the error page
component and the original status. Inertia XHR navigation receives the same
component as a valid Inertia page response, also with the original status. Asset
version and root view resolution come from the Inertia exception integration, not
from the failing route.

The `419` page explains that the session expired and offers "Muat Ulang Halaman"
plus "Kembali ke Beranda". It does not redirect automatically, so no redirect loop
is possible. The `500` page offers the same reload action.

### Homepage loading strategy

The homepage is not deferred. Profiling the seeded demo dataset (4 divisions, 8
members, 5 news articles, 4 gallery items) produced:

- **9 queries**, including the two homepage media slot queries.
- **5,058 bytes** of serialized public props.
- Under **2 ms** for every individual SQL query in the local SQLite sample.
- Constant query counts as lists grow, covered by the existing bounded-query test.

Hero and banner media, statistics, pillars, divisions, featured members, latest
news, and latest gallery are all small, above-the-fold or near-fold reads. Adding
`Inertia::defer` would add a second HTTP request and skeleton layout shift for no
measurable gain, so issue #31 keeps the synchronous response. The Inertia
navigation progress bar remains the only loading feedback for route changes, and
local images keep their `SmartImage` placeholder fallback.

### Search and filter processing

- **Global navbar search** filters the shared `publicSearch` index in local
  JavaScript. It keeps the existing immediate results and has no spinner or
  network request.
- **`/anggota` filters and search** use server-side Inertia navigation. While a
  filter, search debounce, or reset navigation is in flight the page sets
  `aria-busy` on the result region, dims the member grid, shows a small
  "Memperbarui hasil..." indicator, and announces "Memperbarui daftar anggota."
  through a polite live region. A pending-visit counter clears the state on
  success, cancellation, or failure; failed HTTP or network requests announce
  "Gagal memperbarui daftar anggota. Silakan coba lagi." Identical in-flight
  queries are ignored, the search input keeps its value, and other filters are
  preserved. Reset uses the same feedback and still navigates to `/anggota`
  without filters or pagination.
- **News and gallery pagination** are ordinary Inertia links. They rely on the
  existing Inertia progress bar and do not add per-link spinners.

## Reduced motion

`FadeUp` checks `prefers-reduced-motion: reduce` before starting the observer and
adds `motion-reduce:transition-none` plus static opacity/transform utilities. The
content stays visible even when the observer never runs. Global smooth scrolling is
also disabled under the same media query in `resources/css/app.css`.
