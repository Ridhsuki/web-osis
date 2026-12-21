# SEO Audit, Inertia SSR Evaluation, and Architecture Decision

This document records the technical investigation, controlled SSR prototype,
non-SSR alternative evaluation, and architecture decision for GitHub Issue
[#47](https://github.com/Ridhsuki/web-osis/issues/47).

> Scope note: This is an audit and architecture decision record only. It does
> not enable production SSR, install SEO packages, or implement per-page
> metadata ([#48](https://github.com/Ridhsuki/web-osis/issues/48)),
> sitemap/robots controls ([#49](https://github.com/Ridhsuki/web-osis/issues/49)),
> or semantic HTML/breadcrumb updates
> ([#50](https://github.com/Ridhsuki/web-osis/issues/50)).

---

## 1. Executive Decision

**Decision: Do NOT enable production Inertia SSR.**

Retain Laravel + client-side Inertia rendering and implement crawler-visible
per-page metadata directly in Laravel's root Blade template
([`resources/views/app.blade.php`](../resources/views/app.blade.php)) inside
`<x-inertia::head>`, driven by controller/server-provided metadata props and
kept synchronized on client-side navigations with Inertia's `<Head>` component
(`data-inertia` / `head-key` attributes).

- **New Composer or npm dependencies required:** None.
- **Production Node.js runtime required:** None.
- **Impact on `docs/deployment.md`:** Fully compatible with the existing
  ordinary shared-hosting strategy.

---

## 2. Existing Architecture Findings

Inspected against `main` (`3926e57`):

### Stack and Package Versions

| Layer                      | Installed Version                     | Source                                       |
| -------------------------- | ------------------------------------- | -------------------------------------------- |
| PHP                        | `8.4.16` (constraint `^8.3`)          | `composer.json` / local CLI                  |
| Laravel Framework          | `13.46.0`                             | `composer show --direct`                     |
| Inertia Laravel Adapter    | `3.8.0` (`inertiajs/inertia-laravel`) | `composer show --direct`                     |
| Inertia React Integration  | `3.11.0` (`@inertiajs/react`)         | `node_modules/@inertiajs/react/package.json` |
| Inertia Vite Plugin        | `3.11.0` (`@inertiajs/vite`)          | `node_modules/@inertiajs/vite/package.json`  |
| Node.js (local build only) | `v22.22.0`                            | local CLI                                    |

### Current Rendering & Metadata Behavior

1. **Root Blade template (`resources/views/app.blade.php`):**
    - Sets `<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">` (`lang="id"` via `config/app.php` `locale = 'id'`).
    - Uses Inertia v3 Blade components `<x-inertia::head>` and `<x-inertia::app />`.
    - `<x-inertia::head>` contains a static fallback slot:
        - `<title>{{ config('app.name', 'OSIS SMP Baitul Quran Yogyakarta') }}</title>`
        - `<meta data-inertia="description" name="description" content="Website resmi {{ config('app.name', 'OSIS SMP Baitul Quran Yogyakarta') }}." />`
        - `<meta data-inertia="application-name" name="application-name" content="{{ config('app.name', 'OSIS SMP Baitul Quran Yogyakarta') }}" />`
    - No `<link rel="canonical">`, `robots` meta tag, Open Graph (`og:*`) tags, or Twitter Card (`twitter:*`) tags exist in the template.
2. **Inertia `<x-inertia::head>` and `<x-inertia::app />` dispatch (`vendor/inertiajs/inertia-laravel`):**
    - `Inertia\View\Components\Head` calls `app(SsrState::class)->dispatch()`.
    - When an SSR response is returned, `<x-inertia::head>` outputs `$response->head` and `<x-inertia::app />` outputs `$response->body`.
    - When `dispatch()` returns `null`, `<x-inertia::head>` renders its Blade `$slot`, and `<x-inertia::app />` renders `<script data-page="app" type="application/json">...</script><div id="app"></div>`.
3. **Why SSR is inactive in production despite `config/inertia.php`:**
    - `config/inertia.php` has `'ssr' => ['enabled' => true, 'url' => 'http://127.0.0.1:13714']` with `'bundle'` commented out.
    - `Inertia\Ssr\HttpGateway::dispatch()` checks `Vite::isRunningHot()` (`public/hot`). When `public/hot` is absent (production / built assets), it checks `BundleDetector::detect()` for `bootstrap/ssr/ssr.js`, `bootstrap/ssr/app.js`, `bootstrap/ssr/ssr.mjs`, `bootstrap/ssr/app.mjs`, `public/js/ssr.js`, or `public/js/app.js`.
    - Because `bootstrap/ssr` is gitignored and not built in `npm run build`, `bundleExists()` is `false` and Laravel serves client-side Inertia responses without attempting an SSR request.
    - _Local development nuance:_ When Vite dev server is running (`public/hot` exists), `@inertiajs/vite` auto-detects `resources/js/app.tsx` as the SSR entry and exposes `/__inertia_ssr` on the Vite dev server, which Laravel calls during hot-reload dev sessions.
4. **React client setup (`resources/js/app.tsx`) and page `<Head>` usage:**
    - `createInertiaApp` defines `title: (title) => (title ? `${title} - ${appName}` : appName)` and `serverHead: () => [...]` with the same generic `description` and `application-name` fallbacks.
    - Every public, auth, settings, error, and admin page renders `<Head title="..." />` (e.g., `resources/js/pages/news/show.tsx` renders `<Head title={article.title} />`).
    - **Important distinction:**
        1. **HTML returned directly by Laravel (no SSR):** Contains only the static `<x-inertia::head>` slot (`<title>OSIS SMP Baitul Quran Yogyakarta</title>`, generic description) and `<div id="app"></div>`.
        2. **HTML produced by Inertia SSR:** Executes the React tree on a Node.js SSR server, outputting page-specific `<Head>` tags into `<head>` and rendered DOM inside `<div id="app">`.
        3. **DOM changes after JavaScript executes (CSR hydration):** React mounts into `<div id="app">` and Inertia's `<Head>` updates `document.title` in the browser, which is **invisible** to HTTP clients and social scrapers that do not execute JavaScript.
5. **Public routes, controllers, and crawler visibility audit:**
    - Public routes in `routes/web.php`:
        - `/` (`HomeController` -> `home`) — needs crawler-visible metadata and indexability.
        - `/divisi` (`DivisionController` -> `divisions`) — needs crawler-visible metadata; note page embeds member rosters (see privacy boundary).
        - `/anggota` (`MemberController` -> `members`) — directory of student/member records (see privacy boundary; must remain non-indexable by default).
        - `/berita` (`NewsArticleController@index` -> `news/index`) — needs crawler-visible metadata and self-referencing canonicals for pagination.
        - `/berita/{slug}` (`NewsArticleController@show` -> `news/show`) — primary content detail route needing article-specific title, excerpt description, canonical URL, and Open Graph preview tags.
        - `/galeri` (`GalleryController` -> `gallery/index`) — needs crawler-visible metadata and pagination canonicals.
    - Private routes (`routes/admin.php`, `routes/settings.php`, Fortify auth routes) remain governed by authentication and authorization middleware for access control; `public/robots.txt` (currently Laravel default `User-agent: * / Disallow:`) and `noindex` / sitemap directives are out of scope for this audit phase and deferred to Issues #48 and #49.
    - Controllers currently pass domain props (`article`, `relatedArticles`, etc.) and `HandleInertiaRequests` shares `name`, `auth`, `sidebarOpen`, and lazy `publicSearch` on public routes; no SEO head-prop contract exists yet.

---

## 3. Pilot Page Selection

**Selected pilot route:** Berita detail (`/berita/{slug}`), tested with the
synthetic seeded article from `Database\Seeders\NewsArticleSeeder`:

`/berita/pelantikan-pengurus-osis-smp-baitul-quran-yogyakarta-masa-bakti-2026-2027`

**Reasons for selection:**

1. **Dynamic per-record metadata:** Unlike static index pages, every news article requires a unique `<title>`, excerpt-derived `<meta name="description">`, self-referencing `<link rel="canonical">`, `og:type="article"`, and article cover `og:image`.
2. **High link-sharing value:** News articles are the primary URLs shared via messaging apps and social platforms whose link-preview bots typically fetch and parse the initial HTML `<head>` without executing JavaScript.
3. **Privacy-safe test data:** `NewsArticleSeeder` uses synthetic organizational news content and bundled demo cover images, avoiding any personal student/member records.
4. **Note on division detail:** `routes/web.php` exposes `/divisi` as a paginated division index rather than a `/divisi/{slug}` detail route, making `/berita/{slug}` the only public slug-bound detail page.

---

## 4. Non-SSR Baseline HTTP Output Evidence

Tested in an isolated Git worktree detached at `3926e57` (no `public/hot`,
seeded SQLite database via `DemoContentSeeder`, built `public/build/` assets)
served via `php -S 127.0.0.1:18088 -t public` and queried with `curl -sS`:

```bash
curl -sS http://127.0.0.1:18088/berita/pelantikan-pengurus-osis-smp-baitul-quran-yogyakarta-masa-bakti-2026-2027
```

**Observed raw HTTP response:**

- **HTTP status & headers:** `200 OK`, `Content-Type: text/html; charset=utf-8`, `Vary: X-Inertia`.
- **Document language:** `<html lang="id">` — **Present and correct.**
- **Title in initial HTML:** `<title>OSIS SMP Baitul Quran Yogyakarta</title>` — **Generic fallback only**; the article title in `<Head title={article.title} />` is absent from raw HTML.
- **Meta description:** `<meta data-inertia="description" name="description" content="Website resmi OSIS SMP Baitul Quran Yogyakarta." />` — **Generic fallback only.**
- **Canonical URL:** **Absent.**
- **Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:type`):** **Absent.**
- **Twitter Card (`twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`):** **Absent.**
- **Body markup:** `<script data-page="app" type="application/json">{...}</script><div id="app"></div>` — **Empty mount node**; zero pre-rendered `<h1>` or article HTML.
- _(Baseline check on `/` showed the same behavior: `<title>OSIS SMP Baitul Quran Yogyakarta</title>` and `<div id="app"></div>`.)_

---

## 5. Controlled Inertia SSR Prototype Evidence

Executed inside the same isolated Git worktree (`3926e57`, cleaned up after
measurement) using the repository's existing `package.json` script and Laravel
Artisan command with zero new dependencies:

1. **Build step:** `npm run build:ssr` (`vp build && vp build --ssr`).
    - `@inertiajs/vite` 3.11.0 automatically transformed `resources/js/app.tsx` into a Node HTTP SSR server bundle without creating a separate `resources/js/ssr.tsx`.
    - Generated `bootstrap/ssr/` (`2.1M` total including sourcemaps and chunks; `bootstrap/ssr/app.js` `177.07 kB` / `25.81 kB` gzip; `ssr-manifest.json` `10.09 kB`).
2. **Runtime step:** Started the persistent SSR server via `php artisan inertia:start-ssr` (which spawns `node bootstrap/ssr/app.js` listening on `http://127.0.0.1:13714`, verified healthy via `GET /health` -> `{"status":"OK",...}`).
3. **Observed raw HTTP response (unmodified `news/show.tsx` with SSR active):**
    - `<title data-inertia="">Pelantikan Pengurus OSIS SMP Baitul Quran Yogyakarta Masa Bakti 2026/2027 - OSIS SMP Baitul Quran Yogyakarta</title>`
    - Generic `description` and `application-name` from `serverHead()` in `resources/js/app.tsx` (because `news/show.tsx` only passes `title` to `<Head>`).
    - Full pre-rendered `<div id="app">...</div>` containing `<h1 ...>Pelantikan Pengurus OSIS SMP Baitul Quran Yogyakarta Masa Bakti 2026/2027</h1>`, `<article>`, navigation, and footer.
    - _(Home `/` check with SSR active emitted `<title data-inertia="">Beranda - OSIS SMP Baitul Quran Yogyakarta</title>` and `<h1 ...>Generasi Qur'ani, ...</h1>`.)_
4. **Observed raw HTTP response (temporary pilot `<Head>` with OG/canonical/Twitter tags on `news/show.tsx`):**
    - **With SSR daemon running:** All pilot tags (`title`, `description`, `link rel="canonical"`, `og:type`, `og:title`, `og:description`, `og:url`, `og:image`, `twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`) were rendered into the initial HTML `<head>`.
    - **With SSR daemon stopped (`curl` fallback test):** Laravel gracefully fell back to `<x-inertia::head>` and emitted only `<title>OSIS SMP Baitul Quran Yogyakarta</title>` and the generic description; every `<Head>` OG/canonical/description tag disappeared from the raw HTTP response.

---

## 6. Non-SSR Alternative & Side-by-Side Comparison

### Viable Non-SSR Alternative: Server-Side `<x-inertia::head>` + Controller Head Props

Because `Inertia\Response::toResponse()` passes `$page` (and optional `withViewData()`)
to `resources/views/app.blade.php`, Laravel can render per-page `<title>`,
`<meta name="description">`, `<meta name="robots">`, `<link rel="canonical">`,
Open Graph tags, and Twitter Card tags directly inside `<x-inertia::head>` in PHP
on every initial HTTP request.

To prove this without SSR, a controlled Blade `<x-inertia::head>` test was run in
the isolated worktree with `bootstrap/ssr/` deleted and no Node.js process
running. A `curl -sS` request to the pilot `/berita/{slug}` URL returned the
exact page-specific `<title>`, `<meta data-inertia="description">`,
`<link data-inertia="canonical">`, `og:*`, and `twitter:*` tags in the initial
HTTP HTML directly from PHP/Laravel.

Pairing `data-inertia="<key>"` on Blade tags with `head-key="<key>"` on React
`<Head>` elements ensures Inertia updates `<head>` cleanly during client-side
SPA navigation without duplicating tags.

### Evaluation Matrix

| Evaluation                         | Non-SSR (`<x-inertia::head>` + `<Head>`)                                                                                                                                                                                                              | Inertia SSR (`vp build --ssr` + Node daemon)                                                                                                                  |
| ---------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Initial HTML metadata**          | **Measured:** Full `<title>`, `description`, `canonical`, `robots`, `og:*`, `twitter:*` rendered directly by PHP in `<x-inertia::head>`.                                                                                                              | **Measured:** Full `<Head>` tags rendered in `<head>` when Node SSR daemon is running; reverts to generic Blade fallback if daemon is down.                   |
| **Search crawler visibility**      | **High for metadata; JS-dependent for body.** Crawlers see full `<head>` immediately; Googlebot executes the client bundle for body content (`<div id="app">`).                                                                                       | **Full immediate HTML.** Both `<head>` and `<body>` DOM (`<h1>`, `<article>`) are present without JS execution.                                               |
| **Social crawler visibility**      | **Equivalent `<head>` output to SSR.** Initial HTTP HTML exposes `<title>`, `description`, `og:*`, and `twitter:*` tags to crawlers and link-preview bots that parse `<head>` without executing JS (platform link debuggers remain to be run in #48). | **Full `<head>` visibility**, provided the Node SSR daemon is up; silently degrades to generic preview if SSR fails or stops.                                 |
| **JavaScript dependency**          | Body UI still requires JS to hydrate `<div id="app">`.                                                                                                                                                                                                | Initial read-only HTML renders without JS; interactivity still requires JS hydration.                                                                         |
| **Production Node.js requirement** | **Verified: None.** PHP/Laravel renders `<x-inertia::head>` natively.                                                                                                                                                                                 | **Verified: Mandatory.** Requires `node` (or `bun`) running `bootstrap/ssr/app.js` on `127.0.0.1:13714`.                                                      |
| **Shared-hosting compatibility**   | **Compatible.** Matches `docs/deployment.md` (PHP 8.3+, Composer, MySQL, SSH `git pull`).                                                                                                                                                             | **Incompatible.** Target host has no Node.js runtime and no Supervisor/daemon management.                                                                     |
| **Deployment complexity**          | **Low.** Standard `git pull`, `composer install --no-dev`, `config:cache`, `view:cache`.                                                                                                                                                              | **High.** Must ship/build `bootstrap/ssr/` (`2.1M`), start/restart SSR daemon on every release, and handle port/health checks.                                |
| **Runtime supervision**            | **None.** Handled by normal PHP-FPM / web server request lifecycle.                                                                                                                                                                                   | **Required.** Long-running Node HTTP server must stay alive and restart cleanly after crashes or deploys.                                                     |
| **Maintenance complexity**         | **Low–Moderate.** Keep server head props and client `<Head head-key="...">` aligned via shared controller/view-data contract.                                                                                                                         | **High.** Must also keep every React component SSR-safe (guarding `window`, `document`, `matchMedia`, `IntersectionObserver`) and debug hydration/SSR errors. |

---

## 7. Search Crawler and Social Crawler Implications

- **Link-preview and non-JS HTTP bots:**
  Link-preview bots and non-JS crawlers typically fetch only the initial HTTP
  response and parse `<head>` tags (`<title>`, `description`, `og:*`,
  `twitter:*`) without executing JavaScript. Server-rendered `<x-inertia::head>`
  ensures those tags are present in the initial HTTP HTML response without SSR,
  and avoids silent metadata degradation if a Node SSR process crashes. Note
  that this audit verified raw HTTP HTML output via `curl` only; individual
  platform previews (such as WhatsApp, Telegram, Facebook, X, Slack, or Discord)
  were **not** tested in this phase. Platform-specific link-preview validation
  using a link debugger is part of Issue
  [#48](https://github.com/Ridhsuki/web-osis/issues/48)'s Definition of Done.
- **Search crawlers (Googlebot, Bingbot):**
  Both `<title>`, meta descriptions, canonical links, `robots` directives, and
  JSON-LD structured data in `<head>` are immediately visible in raw HTML
  without JS. While Googlebot's Web Rendering Service renders React client-side
  content, non-SSR leaves `<div id="app"></div>` empty for non-JS scrapers and
  requires a two-wave crawl/render pass for body text. For an institutional
  school organization site with modest content volume (Beranda, Divisi,
  Berita, Galeri), that trade-off is acceptable compared to introducing an
  unsupported Node daemon.

---

## 8. Shared-Hosting Compatibility and Deployment Implications

Per [`docs/deployment.md`](deployment.md), the production target is ordinary
shared hosting with:

- PHP `>= 8.3`, Composer 2, MySQL 8.x/MariaDB, SSH `git pull` deployment.
- **No Node.js on the production server.**
- **No Docker, CI/CD deployment pipeline, Redis, or Supervisor.**
- Local frontend builds committed to `public/build/` in separate build commits.

Running Inertia SSR in production requires:

1. Shipping or building `bootstrap/ssr/` (currently `.gitignore`d; `2.1M` in prototype).
2. A Node.js (or Bun) binary installed on the production server.
3. A supervised long-running background process (`php artisan inertia:start-ssr` or `node bootstrap/ssr/app.js`) bound to `127.0.0.1:13714`, plus restart orchestration on every deployment in `docs/deployment.md`.

Because the target hosting environment does not guarantee Node.js or persistent
background process supervision, production SSR is operationally unviable under
current hosting constraints.

---

## 9. Maintenance and Operational Trade-Offs

- **Why no third-party Laravel SEO package is needed right now:**
  The application has only 6 public routes (`/` and 5 sub-routes) and 1 public
  slug-bound model (`NewsArticle`). A lightweight internal metadata builder/DTO
  shared between Laravel (`<x-inertia::head>`) and Inertia props (`<Head>`) is
  fully testable with Pest, avoids third-party upgrade churn on Laravel 13, and
  satisfies the no-unapproved-dependency rule.
- **Trade-off of non-SSR `<x-inertia::head>`:**
  Metadata lives in Laravel controllers/shared resolver + `app.blade.php` for
  initial load and in React `<Head head-key="...">` for SPA transitions. Driving
  both from a single controller-provided `seo` prop (or Inertia view-data +
  shared prop) prevents drift between initial SSR-less HTML and hydrated DOM.
- **Note on `config/inertia.php` and `resources/js/app.tsx`:**
  Leaving `config/inertia.php` without a `bootstrap/ssr/` bundle on disk keeps
  SSR safely inactive in production; Issue #48 should ensure `serverHead` in
  `resources/js/app.tsx` and `<x-inertia::head>` in `app.blade.php` stay
  consistent (or explicitly disable SSR in `config/inertia.php` if desired to
  avoid accidental dev/prod divergence).

---

## 10. Member Privacy and Indexability Boundary

Inspection of [`app/Models/Member.php`](../app/Models/Member.php),
`DivisionController`, `MemberController`, and `BuildPublicSearchIndex` confirms
that student/member records expose personal student data on public pages:

- `name` (student full name)
- `photo_path` / `photo_url` (student portrait photo via `/storage/...`)
- `gender` (`Gender` enum: `Ikhwan` / `Akhwat`)
- `vision_mission` (personal vision and mission text)
- `division_id` / `division.name` and registration date (`registered_at_label`)

**Controls distinction (crawling vs. indexing vs. access control):**

- **Laravel authentication and authorization (`auth`, password confirmation, session guards):** The **only** actual access-control and confidentiality mechanism protecting private/authenticated content (`/admin/*`, `/settings/*`, `/two-factor-challenge`, `/confirm-password`). Private data confidentiality must always rely on Laravel authorization regardless of any robots directives.
- **`noindex` meta tag / `X-Robots-Tag` HTTP header:** **Indexing controls** that instruct compliant search engines not to include a fetched URL in search results.
- **`robots.txt` `Disallow`:** A **crawling control** that instructs compliant crawlers not to fetch matching URLs. It is **not** a security, privacy, or access-control mechanism. Per Google Search Central documentation (`robots-meta-tag` and `robots/intro`), crawlers must be allowed to fetch a URL to observe a `noindex` meta tag or `X-Robots-Tag` header; blocking a URL in `robots.txt` prevents crawlers from seeing `noindex`, and a disallowed URL can still appear in search results based on external links. Do **not** simultaneously disallow a URL in `robots.txt` and rely on crawler-observed `noindex` on that URL for reliable de-indexing.

**Mandatory privacy boundary:**

1. **Default non-indexable student/member exposure:** `/anggota` (and any
   future member detail route, if ever introduced) **must emit `noindex` and remain
   excluded from XML sitemaps** unless and until explicit written school-level
   privacy approval is recorded in Issue #49 with approver identity and date.
   Because search engines must fetch `/anggota` to discover `noindex`, do not
   block `/anggota` in `robots.txt` while relying on `noindex` to keep it out
   of search indexes.
2. **Division page consideration (`/divisi`):** `DivisionController` renders
   division cards containing member names, photos, and vision/mission modals.
   Issue #49 must explicitly decide whether `/divisi` is indexable or requires
   privacy redaction/approval before inclusion in `sitemap.xml`.
3. **Private and authentication routes (`/admin/*`, `/login`, `/two-factor-challenge`, `/confirm-password`, `/settings/*`):**
    - Authenticated routes (`/admin/*`, `/settings/*`, `/two-factor-challenge`, `/confirm-password`) must remain strictly protected by Laravel authentication and authorization regardless of robots directives.
    - Issue #48 specifies `noindex` on `/admin`, `/login`, and `/settings`, while Issue #49 currently carries an acceptance criterion requiring `robots.txt` `Disallow` rules for admin, login, and settings paths alongside `noindex` checks on private routes.
    - **Pre-implementation reconciliation flag for Issue #49:** Before implementing Issue #49 (and when wiring private-route `noindex` in Issue #48), the design must explicitly reconcile the `robots.txt` `Disallow` criterion against the `noindex` criteria—do not assume `Disallow` and crawler-observed `noindex` work together on the same URL. (For example, authenticated `/admin/*` and `/settings/*` already return redirects/401/403 to unauthenticated requests and cannot serve a `200` HTML `<head>` to anonymous crawlers without redirecting to `/login`, whereas unauthenticated `/login` can serve an `X-Robots-Tag: noindex` / `<meta name="robots" content="noindex">` response only if crawlers are permitted to fetch it.)
4. **No personal student data in SEO metadata:** Open Graph, Twitter Card, meta
   descriptions, and JSON-LD must not embed individual student names, portraits,
   or `vision_mission` text without explicit written school approval.

### Adopted Project Decision: Conservative Member Indexability Policy

The project owner has explicitly selected the **conservative non-indexing default**
for public student/member exposure across Issues #48 and #49:

| Route Scope                                       | Indexability Policy                 | Sitemap Inclusion (Phase 48 / #49) |
| ------------------------------------------------- | ----------------------------------- | ---------------------------------- |
| Homepage (`/`)                                    | Indexable (`index, follow`)         | Included                           |
| News index & detail (`/berita`, `/berita/{slug}`) | Indexable (`index, follow`)         | Included                           |
| Gallery (`/galeri`)                               | Indexable (`index, follow`)         | Included                           |
| Division listing (`/divisi`)                      | Non-indexable (`noindex, follow`)   | Excluded                           |
| Member listing (`/anggota`)                       | Non-indexable (`noindex, follow`)   | Excluded                           |
| Login, admin, settings, and error pages           | Non-indexable (`noindex, nofollow`) | Excluded                           |

**Mandatory policy boundaries and clarifications:**

- **Why `/anggota` and `/divisi` stay `noindex, follow`:** Both routes currently render identifiable student information (student names, portrait URLs, gender labels, and personal `vision_mission` text) in their public UI payloads. Neither route is included in future XML sitemaps, and SEO metadata / social previews must never include student names, portraits, gender, personal vision/mission text, or raw search query strings.
- **`noindex` is not access control or confidentiality:** `/anggota` and `/divisi` remain publicly reachable via their URLs, and `noindex` is only an instruction asking compliant search engines to exclude those URLs from search results. It does **not** prevent direct access, viewing, copying, or scraping, and must never be treated as making public student data private or confidential.
- **Crawler access vs. `robots.txt` (`#49` compatibility):** `public/robots.txt` remains unchanged for now. Preserve the distinction between `noindex` (indexing control), `robots.txt` (crawler fetch guidance), and Laravel authentication/authorization (actual access control); do not add `robots.txt` `Disallow` rules to `/anggota`, `/divisi`, `/login`, `/admin`, or `/settings` as a substitute for `noindex`.
- **Future re-evaluation requirement:** Any future decision to make student-identifying information indexable must include an appropriate publication and privacy review, including relevant parent/guardian consent where required.

### Adopted Project Decision: Conservative Member Indexability Policy

The project owner has explicitly selected the **conservative non-indexing default**
for public student/member exposure across Issues #48 and #49:

| Route Scope                                       | Indexability Policy                 | Sitemap Inclusion (Phase 48 / #49) |
| ------------------------------------------------- | ----------------------------------- | ---------------------------------- |
| Homepage (`/`)                                    | Indexable (`index, follow`)         | Included                           |
| News index & detail (`/berita`, `/berita/{slug}`) | Indexable (`index, follow`)         | Included                           |
| Gallery (`/galeri`)                               | Indexable (`index, follow`)         | Included                           |
| Division listing (`/divisi`)                      | Non-indexable (`noindex, follow`)   | Excluded                           |
| Member listing (`/anggota`)                       | Non-indexable (`noindex, follow`)   | Excluded                           |
| Login, admin, settings, and error pages           | Non-indexable (`noindex, nofollow`) | Excluded                           |

**Mandatory policy boundaries and clarifications:**

- **Why `/anggota` and `/divisi` stay `noindex, follow`:** Both routes currently render identifiable student information (student names, portrait URLs, gender labels, and personal `vision_mission` text) in their public UI payloads. Neither route is included in future XML sitemaps, and SEO metadata / social previews must never include student names, portraits, gender, personal vision/mission text, or raw search query strings.
- **`noindex` is not access control or confidentiality:** `/anggota` and `/divisi` remain publicly reachable via their URLs, and `noindex` is only an instruction asking compliant search engines to exclude those URLs from search results. It does **not** prevent direct access, viewing, copying, or scraping, and must never be treated as making public student data private or confidential.
- **Crawler access vs. `robots.txt` (`#49` compatibility):** `public/robots.txt` remains unchanged for now. Preserve the distinction between `noindex` (indexing control), `robots.txt` (crawler fetch guidance), and Laravel authentication/authorization (actual access control); do not add `robots.txt` `Disallow` rules to `/anggota`, `/divisi`, `/login`, `/admin`, or `/settings` as a substitute for `noindex`.
- **Future re-evaluation requirement:** Any future decision to make student-identifying information indexable must include an appropriate publication and privacy review, including relevant parent/guardian consent where required.

---

## 11. Follow-Up Requirements for Issues #48, #49, #50, and #52

### Issue #48 — Per-Page Metadata, Canonical URLs, and Open Graph Tags

- Pass structured per-page SEO metadata from public controllers (`HomeController`, `DivisionController`, `MemberController`, `NewsArticleController`, `GalleryController`) and private/error responses into Inertia props/view data.
- Render `<title>`, `description`, `robots`, `<link rel="canonical">`, Open Graph (`og:*`), and Twitter Card (`twitter:*`) tags inside `<x-inertia::head>` in `resources/views/app.blade.php` using `data-inertia="<key>"` attributes.
- Mirror updates in React `<Head>` using matching `head-key="<key>"` attributes so client-side Inertia navigation never leaves stale or duplicated tags.
- Ensure paginated (`/berita?page=2`, `/divisi?page=2`, `/galeri?page=2`) and filtered (`/anggota?...`) URLs handle self-canonicals and `noindex` appropriately.
- Add Pest feature tests asserting raw initial HTML `<head>` tags (not only Inertia JSON props) for public pages and `noindex` on private/auth/settings routes (coordinated with the `#49` `robots.txt` vs. `noindex` reconciliation).
- Validate social link previews with a link debugger as required by `#48`'s Definition of Done.
- _(Note from #48 collaborator comment: replacing default Laravel favicon with the OSIS brand mark should be tracked/addressed alongside #48 or a dedicated UI task.)_

### Issue #49 — Sitemap, `robots.txt`, and Member Privacy Controls

- Reconcile `#49`'s `robots.txt` `Disallow` acceptance criterion (admin, login, settings) with `#48`/`#49`'s `noindex` requirements before implementation, remembering that `robots.txt` controls crawling (not access or confidentiality) and prevents crawlers from seeing `noindex` on disallowed URLs.
- Record explicit written school-level privacy approval (approver and date) before allowing any student/member indexability; default `/anggota` (and member detail exposure) to `noindex` (without blocking `/anggota` from crawler inspection of `noindex` if `noindex` is relied upon) and decide `/divisi` privacy/indexability explicitly.
- Update `public/robots.txt` with a `Sitemap:` directive and reconciled crawl rules, and implement database-driven `sitemap.xml` excluding private routes and unapproved student/member URLs, plus `noindex` handling for filtered/duplicate listing states.

### Issue #50 — Semantic HTML, Heading Hierarchy, Breadcrumbs, and Internal Linking

- Complete semantic landmark and heading-order audit across all public pages (`home`, `divisions`, `members`, `news/index`, `news/show`, `gallery/index`).
- Add breadcrumbs with `BreadcrumbList` JSON-LD rendered in initial HTML `<head>` (or server-rendered script tag) on detail pages (`news/show`), plus meaningful internal cross-links.

### Issue #52 — Image SEO, Core Web Vitals, and Lighthouse Verification

- Remains blocked on #48, #49, and #50; will measure mobile LCP, CLS, INP, alt text, image dimensions, and Lighthouse SEO score (`>= 95`) once metadata and semantic markup ship.

---

## 12. Explicitly Deferred Work & Assumptions Requiring Owner Approval

The following items are explicitly **deferred** from Issue #47 and require
future implementation PRs or owner decisions:

1. **Conservative member indexability policy (Adopted by Owner for #48 / #49):** The project owner selected conservative `noindex, follow` for `/anggota` and `/divisi` (keeping both excluded from future sitemaps while remaining publicly accessible routes). Any future move to index student-identifying records requires an appropriate publication and privacy review, including relevant parent/guardian consent where required.
2. **Default social share image & brand favicon assets (Implemented in #48):** Default raster preview `public/images/og-default.png` (`1200x630`) and OSIS brand favicons (`public/favicon.svg`, `public/favicon.ico`, `public/apple-touch-icon.png`) have been generated from `brand-mark.tsx` and the existing site design tokens; post-deploy social link-preview validation on the live production domain remains pending.
3. **Production hosting verification R2–R5 (Owner / Host):** Real-host PHP version, web server type, HTTPS/HSTS, and upload script-denial checks recorded as pending in [`docs/deployment.md`](deployment.md).
4. **Future SSR reconsideration trigger:** Revisit Inertia SSR only if hosting migrates to an environment supporting Node.js/Bun process supervision (VPS, container platform, or Laravel Cloud) **and** crawler telemetry shows non-JS body rendering is required beyond `<x-inertia::head>` metadata.
