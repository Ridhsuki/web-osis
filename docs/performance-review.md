# Public page performance review

This review closes the performance scope of Issue #45: eliminate N+1 queries,
confirm the indexes behind the documented access paths, paginate lists that can
grow, and enforce query budgets with Pest tests.

The audit covers the public website first because those pages are unauthenticated
and receive repeated traffic. Admin listings are reviewed where they load related
records, aggregate counts, or unpaginated collections.

## Audited pages and controllers

| Page                 | Controller | Inertia component | List state before review |
| -------------------- | ---------- | ----------------- | ------------------------ |
| Beranda (`/`)        | 96         | 100               | 100                      | 1.4 s | 326 ms | 0   | 240 ms | pass |
| Divisi (`/divisi`)   | 100        | 69*               | 100                      | 0.9 s | 243 ms | 0   | 80 ms  | pass |
| Anggota (`/anggota`) | 97         | 69*               | 100                      | 1.1 s | 348 ms | 0   | 180 ms | pass |
| Berita (`/berita`)   | 98         | 100               | 100                      | 1.2 s | 279 ms | 0   | 160 ms | pass |
| Galeri (`/galeri`)   | 97         | 100               | 100                      | 1.3 s | 286 ms | 0   | 200 ms | pass |
| Berita detail        | 97         | 100               | 100                      | 1.2 s | 330 ms | 0   | 210 ms | pass |

The admin review covered `Admin\DashboardController`, the divisions, members,
news, gallery, homepage media, pillars, and finance listing controllers. Every
admin listing except divisions and pillars already paginates.

## Method

Query counts are measured with Laravel's query log on a full Inertia page request.
Fixture creation runs before the log is enabled, so migrations, factories, uploads,
and seed data never count against a page budget. The measurement clones the request
in isolation for every page.

The public pages share one lazy `publicSearch` Inertia prop built by
`BuildPublicSearchIndex`. That single `UNION ALL` query is included in every budget
because it runs on every full public page load.

## Findings and fixes

### No N+1 queries remained on the audited pages

The public controllers already used the right primitives:

- `HomeController` uses `withCount('members')` for division totals, eager loads
  `division:id,name` for the four featured members, and caps pillars, news, and
  gallery queries with `limit()`.
- `MemberController` eager loads `division:id,name`, selects only public columns,
  and returns normalized filters plus pagination metadata.
- `DivisionController` eager loads `members` in one additional query.
- News and gallery models have no relationships on these pages.
- The admin dashboard splits member totals in one aggregate query and eager loads
  the division for the five latest members.
- Admin divisions and homepage media use `withCount` or `with` for counts and slots.

No relationship was eager loaded without a payload field that consumes it.

### Divisi loaded the whole division and member table

`DivisionController` previously called `get()` on every division and eager loaded
every member of every division. A growing roster therefore inflated both the query
result and the Inertia payload without limit.

The controller now paginates ordered divisions at 6 per page. Members are still
eager loaded in one query, but only for the divisions on the current page. The page
keeps the same per-division grouping, card markup, empty states, and detail modal.
A `page` value beyond the last page redirects to the final page, matching the
Anggota, Berita, and Galeri behavior.

The navbar search links each division anchor. Because divisions now paginate,
`BuildPublicSearchIndex` derives the owning page from the ordered division rank and
emits `/divisi?page=N#divisi-ID` for divisions after the first page. Page-one
anchors remain `/divisi#divisi-ID`.

### Members, news, and gallery were already paginated

Their per-page sizes are unchanged:

- Anggota: 12 members, the four-column grid times three rows.
- Berita: 4 articles.
- Galeri: 12 items.

Pagination counts, filtered totals, and out-of-range redirects were already correct.
No contract changes were required.

### Aggregate counts stay in SQL

Beranda uses `withCount` and `count()` instead of hydrating rows. The admin
dashboard keeps its single `COUNT`/`SUM(CASE ...)` query for member totals. Finance
summaries already use one aggregate query for the filtered ledger.

### Admin listing decisions

| Listing                | Decision                                                                                                                     |
| ---------------------- | ---------------------------------------------------------------------------------------------------------------------------- |
| Admin divisions        | Not paginated. A division list is a small structural collection, and the create/edit dialogs need the full ordering context. |
| Admin pillars          | Not paginated. The homepage renders a fixed curated set in `sort_order`.                                                     |
| Members, news, gallery | Already paginated at 15, 15, and 12.                                                                                         |
| Homepage media library | Already paginated at 12.                                                                                                     |
| Finance ledger         | Already paginated at 15 with SQL aggregate totals for the filtered set.                                                      |

## Index review

No new migration was necessary. Each paginated or filtered access path is covered by
an existing index, and the database-engine compatibility strategy is unchanged.

| Table                  | Index                                           | Access path                                                                                     |
| ---------------------- | ----------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| `divisions`            | `index(sort_order, id)`                         | Ordered division pages on Beranda, Divisi, Anggota filters, and admin management                |
| `divisions`            | `unique(name_key)`                              | Case-insensitive duplicate prevention on create and update                                      |
| `members`              | `index(division_id, gender)`                    | Division rosters, correlated member counts, combined division and gender filters                |
| `members`              | `index(gender)`                                 | Gender-only filters and member summary counts                                                   |
| `members`              | `index(name)`                                   | Name ordering and lookup; the index cannot accelerate a leading-wildcard `LIKE '%term%'` search |
| `news_articles`        | `unique(slug)`                                  | `/berita/{slug}` route binding                                                                  |
| `news_articles`        | `index(published_date, id)`                     | Newest-first news pagination and homepage latest-news query                                     |
| `gallery_items`        | `index(created_at, id)`                         | Newest-first gallery pagination, homepage preview, and admin grid                               |
| `pillars`              | `index(sort_order, id)`                         | Ordered homepage pillars and admin list                                                         |
| `homepage_media`       | `index(position, created_at)`                   | Position-filtered media queries                                                                 |
| `homepage_slots`       | `unique(slot)` / `index(homepage_media_id)`     | Active slot lookup and foreign-key lookups                                                      |
| `finance_transactions` | `index(transaction_date, id)`                   | Newest-first ledger pagination                                                                  |
| `finance_transactions` | `index(transaction_type, transaction_date, id)` | Type-filtered ledger listing and SQL aggregates                                                 |
| `finance_transactions` | `index(category)`                               | Category filtering                                                                              |

Search filters use `LOWER(...) LIKE '%term%'` with escaped user wildcards. MySQL,
MariaDB, and SQLite can only scan an index or table for a leading wildcard. A
`FULLTEXT` index would help MySQL but is not portable to SQLite, so the application
keeps the portable query. The navbar search index is built with one query and the
member directory search stays bounded by pagination.

### Query-plan verification

Query plans were inspected on the local MariaDB server and on a migrated SQLite
database:

- Divisi ordering scans `divisions_sort_order_id_index`.
- Division member loading searches `members_division_id_gender_index` on SQLite;
  MariaDB may prefer the primary key for the `ORDER BY id` variant on very small
  tables, which is still bounded by the paginated division set.
- Combined division and gender filtering searches
  `members_division_id_gender_index`.
- News pagination scans `news_articles_published_date_id_index`; slug lookup uses
  `news_articles_slug_unique`.
- Gallery pagination scans `gallery_items_created_at_id_index`.
- The `withCount('members')` subquery searches the `(division_id, gender)` index.
- Member name search scans the `members_name_index` because of the leading wildcard.

The local server is MariaDB, not MySQL 8.4. The MySQL 8.4 job in GitHub Actions runs
the same migrations and the full Pest suite, including the query-budget tests.
MariaDB 10.4 is not part of the verified CI matrix, so these local plans are
lab observations, not a verified compatibility claim.

## Query budgets

Budgets are exact counts observed for one full public page load. They include the
shared `publicSearch` query and pagination count queries, and exclude fixture setup.

| Page          | Budget | Query composition                            |
| ------------- | -----: | -------------------------------------------- |
| Beranda       |     96 | 100                                          | 100 | 1.4 s | 326 ms | 0   | 240 ms | pass |
| Divisi        |    100 | 69*                                          | 100 | 0.9 s | 243 ms | 0   | 80 ms  | pass |
| Anggota       |     97 | 69*                                          | 100 | 1.1 s | 348 ms | 0   | 180 ms | pass |
| Berita        |      3 | Search index, pagination count, article page |
| Galeri        |     97 | 100                                          | 100 | 1.3 s | 286 ms | 0   | 200 ms | pass |
| Berita detail |     97 | 100                                          | 100 | 1.2 s | 330 ms | 0   | 210 ms | pass |

Beranda assumes both homepage slots are active. Without slot rows, the eager load of
`homepageMedia` is skipped and the page uses 9 queries; the test seeds both slots so
the budget reflects a configured homepage.

MySQL and SQLite return the same counts for these pages. No driver-specific budget
allowance is required.

## Query-budget tests

`tests/Feature/PublicPageQueryBudgetTest.php` enforces all five public budgets, and
`tests/Feature/NewsPagesTest.php` covers the Berita detail budget.

The test:

1. Creates a realistic small fixture: 2 divisions with 2 members each, 3 pillars,
   3 news articles, 3 gallery items, and both active homepage slots.
2. Measures every public page with `DB::flushQueryLog()` and `DB::enableQueryLog()`
   around the HTTP request only.
3. Grows the fixture to 8 divisions with 6 members each and 12 pillars, articles,
   and gallery items.
4. Measures every page again.
5. Asserts that each page keeps the same count at both dataset sizes and stays at or
   below its documented budget.

The equality assertion is the N+1 guard: adding related rows must not add queries.
The explicit budget catches a new constant query added to a page. The fixture sizes
cross every pagination boundary except the Divisi page size; `DivisionPageTest`
covers division pagination directly and asserts the SQL `LIMIT 6`.

Existing per-page query tests remain in place for Beranda, Divisi, Anggota, Berita,
Galeri, and the admin member directory. The consolidated test is the documented,
single source for the public budgets.

## Remaining considerations outside this review

- **Shared search payload:** the navbar search index is one query but returns every
  division, member, and news row, including search text. It is bounded by query
  count, not by row count. Moving search to a debounced server endpoint is a separate
  feature.
- **Admin pickers:** the homepage media gallery picker and the pillar member-photo
  picker load every eligible row in one query. They are modal selectors rather than
  listing pages; paginating or searching them server-side is separate admin work.
- **Divisi roster size:** each paginated division still renders its full member
  roster. The roster is bounded by organization size, and `/anggota?division_id=`
  provides the paginated directory for a specific division.
- **Query plans:** plans were inspected on the local MariaDB server and SQLite only. The
  MySQL 8.4 CI job verifies behavior and schema, not `EXPLAIN` output, and MariaDB
  10.4 is not part of the verified CI matrix.

## Phase 53: image SEO, Core Web Vitals, and upload optimization (Issue #52)

This section closes the repository-controlled image and Core Web Vitals checks in
Issue #52 without duplicating the query/index review from Issue #45 above.

### Image audit and fixes

| Area                     | Finding                                                                                                                                                                                                                                                                           | Fix                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| ------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Upload storage           | `StoreImage` stored validated JPEG/PNG/WebP uploads raw, so oversized camera/design files reached public pages unchanged.                                                                                                                                                         | Added `App\Actions\Media\OptimizeImage` and wired it into `StoreImage`. With GD available, uploads are resized to a maximum 1920 px edge while preserving aspect ratio and format (JPEG/WebP quality 82, PNG compression level 9, alpha preserved, JPEG EXIF orientation normalized). If GD is unavailable, PHP memory is insufficient, decoding/encoding fails, or re-encoding does not reduce an already-small image, `StoreImage` safely stores the original upload unchanged. Existing 5 MB and 8192 px validation limits remain unchanged. |
| Above-the-fold rendering | `FadeUp` started every section at `opacity-0` until hydration and `IntersectionObserver` ran. The hero, first news/gallery cards, news cover, and first member cards could delay LCP paint.                                                                                       | Added `FadeUp immediate`, used for above-the-fold hero/header/first-card/article content. Remaining below-the-fold sections keep the scroll-triggered entrance animation and reduced-motion behavior.                                                                                                                                                                                                                                                                                                                                           |
| LCP priority             | Hero, news detail, news listing, and gallery listing images lacked priority hints or were hidden in client-rendered markup.                                                                                                                                                       | Added `fetchPriority="high"` and `loading="eager"` to the first above-the-fold image per public view. `SmartImage` keeps `loading="lazy"` by default for below-the-fold images.                                                                                                                                                                                                                                                                                                                                                                 |
| Image dimensions / CLS   | `SmartImage` had no `width`/`height` attributes; Lighthouse `unsized-images` failed on all audited pages even though CSS aspect-ratio containers produced CLS 0.                                                                                                                  | `SmartImage` now emits explicit fallback `width="1200" height="800"` attributes (overridable by callers) while existing aspect-ratio/fixed-size containers control rendered cropping. All audited pages now pass `unsized-images` with CLS 0.                                                                                                                                                                                                                                                                                                   |
| Image preload            | The LCP image was only discoverable after Inertia's JavaScript hydrated, causing simulated mobile LCP delays of ~5.5 s despite fast local paint.                                                                                                                                  | Added optional `preload_image` to the server-built SEO payload and rendered `<link rel="preload" as="image" fetchpriority="high">` in `resources/views/app.blade.php` for the real hero/cover/first-card/member image when present. Placeholder/fallback images are not preloaded. Raw HTML assertions cover every public page.                                                                                                                                                                                                                 |
| Alt text                 | Public content images already had meaningful alt text. The only public empty alt is the member thumbnail in navbar search results, which is intentionally decorative beside the member name; the admin dashboard news thumbnail is similarly decorative beside its labelled link. | Kept those `alt=""` cases and added a Vitest contract covering meaningful public alt text plus eager/lazy priority across Beranda, Berita, news detail, Galeri, Anggota, and Divisi.                                                                                                                                                                                                                                                                                                                                                            |
| Contrast cleanups        | Lighthouse accessiblity audits found leftover low-contrast brand/muted token usages in page/section headings and member badges.                                                                                                                                                   | Changed those text usages to the documented darker tokens (`text-brand-hover`, `text-slate-600`) without changing palette tokens or layouts.                                                                                                                                                                                                                                                                                                                                                                                                    |

Tests added or extended:

- `tests/Feature/MediaUploadAndValidationTest.php`: oversized JPEG resize, recompression, small-image dimension/PNG alpha preservation, unavailable-optimizer fallback, WebP format preservation, and existing rejection/rollback coverage.
- `tests/Feature/PublicSeoMetadataTest.php`: raw HTML preload link assertions for each public page and no image preload for placeholders/fallback pages.
- `resources/js/components/public-semantic-structure.test.tsx`: above-the-fold `FadeUp immediate` visibility, alt text, width/height attributes, and eager/high-priority first-image contracts across Beranda, Berita, Berita detail, Galeri, Anggota, and Divisi.

### Responsive sizing decision

Uploads keep one optimized derivative (longest edge <= 1920 px) served through CSS
responsive aspect containers (`w-full`, `h-full`, `object-cover`) rather than
generating multiple `srcset` variants. The application has bounded uploads, simple
fixed-aspect public cards, and small bundled demo assets; adding multi-variant
storage, URL resolution, and cleanup lifecycle is not justified by current measured
savings. If production field data later shows oversized mobile image transfer,
multi-variant `srcset` generation can be added behind the same `StoreImage` /
`ResolveImageUrl` boundary.

### Lighthouse lab verification

Recorded on 2026-12-22 against an isolated local copy with seeded SQLite demo
content, built Vite assets, `php artisan serve` on `127.0.0.1:8123`, Lighthouse
`13.9.1`, mobile form factor, Chromium headless (`/usr/bin/chromium`). This is a lab
run only; it is not a production benchmark and the public demo site was not tested.

| Page                 | Performance | SEO | Accessibility | LCP (simulated) | Observed LCP | CLS |    TBT | Unsized images |
| -------------------- | ----------: | --: | ------------: | --------------: | -----------: | --: | -----: | -------------: |
| Beranda (`/`)        |          96 | 100 |           100 |           1.4 s |       326 ms |   0 | 240 ms |           pass |
| Berita (`/berita`)   |          98 | 100 |           100 |           1.2 s |       279 ms |   0 | 160 ms |           pass |
| Berita detail        |          97 | 100 |           100 |           1.2 s |       330 ms |   0 | 210 ms |           pass |
| Galeri (`/galeri`)   |          97 | 100 |           100 |           1.3 s |       286 ms |   0 | 200 ms |           pass |
| Divisi (`/divisi`)   |         100 | 69* |           100 |           0.9 s |       243 ms |   0 |  80 ms |           pass |
| Anggota (`/anggota`) |          97 | 69* |           100 |           1.1 s |       348 ms |   0 | 180 ms |           pass |

\* Divisi and Anggota intentionally emit `noindex, follow` and `X-Robots-Tag`
under the member privacy boundary, so Lighthouse's `is-crawlable` SEO audit fails
by design. Every indexable public page scores 100 SEO (>= 95 target).

Lab notes and limitations:

- Scores vary between local runs because `php artisan serve`, headless Chromium,
  and host CPU scheduling are not a production web server. Across repeated runs,
  home TBT ranged roughly 190-400 ms; the recorded table keeps one complete final
  run rather than cherry-picking the best score.
- Lighthouse's local `cache-insight` reports large potential cache savings because
  `php artisan serve` does not send production cache headers or compression. Those
  are hosting/CDN configuration concerns outside the repository-controlled code and
  are not claimed as validated on production.
- **INP field data is not available in this environment and was not fabricated.**
  Local Lighthouse reports Total Blocking Time as a lab proxy. Real-user INP must be
  collected from production CrUX/Search Console or a privacy-respecting RUM
  integration over a representative 28-day window after deployment; no analytics
  dependency was added here.
- Beranda, Berita detail, and Galeri were the required Lighthouse pages; Divisi and
  Anggota were also run to verify no image-size or CLS regressions.
