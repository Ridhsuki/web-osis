<?php

namespace App\Actions\Seo;

use App\Actions\Media\ResolveImageUrl;
use App\Models\NewsArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Build deterministic, crawler-visible SEO, Open Graph, and Twitter Card metadata
 * anchored to the configured application origin without trusting incoming Host headers.
 *
 * @phpstan-type OpenGraphPayload array{
 *     title: string,
 *     description: string,
 *     type: 'website'|'article',
 *     url: string,
 *     image: string,
 *     site_name: string,
 *     locale: string,
 *     published_time?: string,
 * }
 * @phpstan-type TwitterCardPayload array{
 *     card: 'summary'|'summary_large_image',
 *     title: string,
 *     description: string,
 *     image: string,
 * }
 * @phpstan-type SeoBreadcrumbItem array{
 *     label: string,
 *     href: string,
 *     url: string,
 * }
 * @phpstan-type SeoPayload array{
 *     title: string,
 *     full_title: string,
 *     description: string|null,
 *     robots: string,
 *     canonical: string|null,
 *     og: OpenGraphPayload|null,
 *     twitter: TwitterCardPayload|null,
 *     breadcrumbs: list<SeoBreadcrumbItem>,
 *     preload_image: string|null,
 * }
 */
class BuildSeoMetadata
{
    private const int DESCRIPTION_MAX_LENGTH = 160;

    private const string DEFAULT_APP_NAME = 'OSIS SMP Baitul Quran Yogyakarta';

    private const string DEFAULT_SHARE_IMAGE_PATH = 'images/og-default.png';

    private const string OG_LOCALE = 'id_ID';

    /**
     * Private route names mapped to their Indonesian page titles.
     *
     * @var array<string, string>
     */
    private const array PRIVATE_ROUTE_TITLES = [
        'login' => 'Masuk Admin',
        'two-factor.login' => 'Autentikasi Dua Faktor',
        'password.confirm' => 'Konfirmasi Kata Sandi',
        'profile.edit' => 'Pengaturan Profil',
        'security.edit' => 'Pengaturan Keamanan',
        'admin.dashboard' => 'Dashboard Admin',
        'admin.homepage-media.index' => 'Beranda Media',
        'admin.pillars.index' => 'Pilar',
        'admin.divisions.index' => 'Divisi',
        'admin.members.index' => 'Anggota',
        'admin.news.index' => 'Berita',
        'admin.gallery.index' => 'Galeri',
        'admin.finance.index' => 'Dana OSIS',
    ];

    /**
     * Error status titles matching the public error page.
     *
     * @var array<int, string>
     */
    private const array ERROR_TITLES = [
        403 => 'Anda tidak memiliki akses ke halaman ini',
        404 => 'Halaman tidak ditemukan',
        419 => 'Sesi Anda telah kedaluwarsa',
        500 => 'Terjadi kesalahan pada server',
    ];

    /**
     * Build SEO metadata for the public homepage.
     *
     * @param  array{
     *     hero?: array{title: string|null, image_url: string, is_placeholder: bool},
     *     banner?: array{title: string|null, image_url: string, is_placeholder: bool},
     * }  $media
     * @return SeoPayload
     */
    public function forHome(array $media): array
    {
        $title = 'Beranda';
        $fullTitle = $this->formatFullTitle($title);
        $description = 'Profil resmi '.$this->appName().': wadah pembinaan kepemimpinan, struktur divisi, program kerja, kabar kegiatan, dan dokumentasi pelajar.';
        $canonical = $this->canonicalUrl('/');

        $heroCandidate = isset($media['hero']) && ! $media['hero']['is_placeholder']
            ? $media['hero']['image_url']
            : null;
        $imageCandidate = $heroCandidate;

        if ($imageCandidate === null && isset($media['banner']) && ! $media['banner']['is_placeholder']) {
            $imageCandidate = $media['banner']['image_url'];
        }

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'index, follow',
            canonical: $canonical,
            ogTitle: $fullTitle,
            ogType: 'website',
            image: $this->resolveShareImageUrl($imageCandidate),
            preloadImage: $heroCandidate,
        );
    }

    /**
     * Build SEO metadata for the public Divisi page.
     *
     * Kept non-indexable while division cards display identifiable student records.
     *
     * @return SeoPayload
     */
    public function forDivisions(int $currentPage, int $lastPage): array
    {
        $title = $currentPage > 1 ? "Divisi - Halaman {$currentPage}" : 'Divisi';
        $fullTitle = $this->formatFullTitle($title);
        $description = $currentPage > 1
            ? "Struktur dan tata kelola divisi {$this->appName()} halaman {$currentPage} dari {$lastPage}."
            : "Struktur dan tata kelola divisi {$this->appName()} beserta bidang kerja kepengurusan organisasi.";
        $canonical = $this->canonicalUrl(
            '/divisi',
            $currentPage > 1 ? ['page' => $currentPage] : [],
        );

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'noindex, follow',
            canonical: $canonical,
            ogTitle: $fullTitle,
            ogType: 'website',
            image: $this->resolveShareImageUrl(),
        );
    }

    /**
     * Build SEO metadata for the public Anggota directory.
     *
     * Kept non-indexable by default under the member privacy boundary and never
     * reflects student names, portraits, or raw user search terms into metadata.
     *
     * @param  array{division_id: int|null, gender: string|null, q: string|null}  $filters
     * @return SeoPayload
     */
    public function forMembers(array $filters, int $currentPage, int $lastPage, ?string $preloadImage = null): array
    {
        $hasFilters = ($filters['division_id'] ?? null) !== null
            || ($filters['gender'] ?? null) !== null
            || ($filters['q'] ?? null) !== null;

        $title = $currentPage > 1 ? "Anggota - Halaman {$currentPage}" : 'Anggota';
        $fullTitle = $this->formatFullTitle($title);

        if ($hasFilters) {
            $description = "Hasil penyaringan direktori pengurus {$this->appName()} berdasarkan divisi dan kategori kepengurusan.";
        } elseif ($currentPage > 1) {
            $description = "Direktori pengurus {$this->appName()} halaman {$currentPage} dari {$lastPage}.";
        } else {
            $description = "Direktori pengurus {$this->appName()} berdasarkan divisi dan kategori kepengurusan Ikhwan serta Akhwat.";
        }

        $query = [];

        if (($filters['division_id'] ?? null) !== null) {
            $query['division_id'] = $filters['division_id'];
        }

        if (($filters['gender'] ?? null) !== null) {
            $query['gender'] = $filters['gender'];
        }

        if (($filters['q'] ?? null) !== null && $filters['q'] !== '') {
            $query['q'] = $filters['q'];
        }

        if ($currentPage > 1) {
            $query['page'] = $currentPage;
        }

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'noindex, follow',
            canonical: $this->canonicalUrl('/anggota', $query),
            ogTitle: $fullTitle,
            ogType: 'website',
            image: $this->resolveShareImageUrl(),
            preloadImage: $preloadImage,
        );
    }

    /**
     * Build SEO metadata for the public Berita index page.
     *
     * @return SeoPayload
     */
    public function forNewsIndex(int $currentPage, int $lastPage, ?string $preloadImage = null): array
    {
        $title = $currentPage > 1 ? "Berita - Halaman {$currentPage}" : 'Berita';
        $fullTitle = $this->formatFullTitle($title);
        $description = $currentPage > 1
            ? "Arsip berita dan publikasi kegiatan {$this->appName()} halaman {$currentPage} dari {$lastPage}."
            : "Kumpulan berita, rilis kegiatan, dan publikasi resmi program kerja {$this->appName()}.";
        $canonical = $this->canonicalUrl(
            '/berita',
            $currentPage > 1 ? ['page' => $currentPage] : [],
        );

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'index, follow',
            canonical: $canonical,
            ogTitle: $fullTitle,
            ogType: 'website',
            image: $this->resolveShareImageUrl(),
            preloadImage: $preloadImage,
        );
    }

    /**
     * Build SEO metadata for a public Berita detail article page.
     *
     * @return SeoPayload
     */
    public function forNewsShow(NewsArticle $article): array
    {
        $title = $this->sanitizePlainText($article->title);

        if ($title === '') {
            $title = 'Berita';
        }

        $fullTitle = $this->formatFullTitle($title);
        $description = $this->deriveArticleDescription($article->content, $title);
        $articlePath = route('news.show', $article, absolute: false);
        $canonical = $this->canonicalUrl($articlePath);
        $breadcrumbs = [
            [
                'label' => 'Beranda',
                'href' => route('home', absolute: false),
                'url' => $this->canonicalUrl('/'),
            ],
            [
                'label' => 'Berita',
                'href' => route('news.index', absolute: false),
                'url' => $this->canonicalUrl('/berita'),
            ],
            [
                'label' => $title,
                'href' => $articlePath,
                'url' => $canonical,
            ],
        ];

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'index, follow',
            canonical: $canonical,
            ogTitle: $title,
            ogType: 'article',
            image: $this->resolveShareImageUrl($article->image_url),
            publishedTime: $article->published_date->toDateString(),
            breadcrumbs: $breadcrumbs,
            preloadImage: $article->image_url,
        );
    }

    /**
     * Build SEO metadata for the public Galeri index page.
     *
     * @return SeoPayload
     */
    public function forGallery(int $currentPage, int $lastPage, ?string $preloadImage = null): array
    {
        $title = $currentPage > 1 ? "Galeri - Halaman {$currentPage}" : 'Galeri';
        $fullTitle = $this->formatFullTitle($title);
        $description = $currentPage > 1
            ? "Galeri dokumentasi kegiatan {$this->appName()} halaman {$currentPage} dari {$lastPage}."
            : "Galeri foto dokumentasi kegiatan, forum pelajar, dan aksi sosial {$this->appName()}.";
        $canonical = $this->canonicalUrl(
            '/galeri',
            $currentPage > 1 ? ['page' => $currentPage] : [],
        );

        return $this->publicPayload(
            title: $title,
            fullTitle: $fullTitle,
            description: $description,
            robots: 'index, follow',
            canonical: $canonical,
            ogTitle: $fullTitle,
            ogType: 'website',
            image: $this->resolveShareImageUrl(),
            preloadImage: $preloadImage,
        );
    }

    /**
     * Build safe non-indexable metadata for authenticated, auth, and fallback routes.
     *
     * @return SeoPayload
     */
    public function forRequest(Request $request): array
    {
        $routeName = $request->route()?->getName();
        $resolvedName = is_string($routeName) ? $routeName : null;

        if ($resolvedName !== null && isset(self::PRIVATE_ROUTE_TITLES[$resolvedName])) {
            $title = self::PRIVATE_ROUTE_TITLES[$resolvedName];
        } elseif ($request->is('admin', 'admin/*')) {
            $title = 'Panel Administrator';
        } elseif ($request->is('settings', 'settings/*')) {
            $title = 'Pengaturan';
        } else {
            $title = '';
        }

        return [
            'title' => $title,
            'full_title' => $this->formatFullTitle($title),
            'description' => null,
            'robots' => 'noindex, nofollow',
            'canonical' => null,
            'og' => null,
            'twitter' => null,
            'breadcrumbs' => [],
            'preload_image' => null,
        ];
    }

    /**
     * Build non-indexable metadata for HTTP error pages without reading shared session/DB state.
     *
     * @return SeoPayload
     */
    public function forError(int $status): array
    {
        $resolvedStatus = isset(self::ERROR_TITLES[$status]) ? $status : 500;
        $title = "{$resolvedStatus} - ".self::ERROR_TITLES[$resolvedStatus];

        return [
            'title' => $title,
            'full_title' => $this->formatFullTitle($title),
            'description' => null,
            'robots' => 'noindex, nofollow',
            'canonical' => null,
            'og' => null,
            'twitter' => null,
            'breadcrumbs' => [],
            'preload_image' => null,
        ];
    }

    /**
     * Build a canonical URL anchored to the configured application origin.
     *
     * @param  array<string, int|string>  $query
     */
    public function canonicalUrl(string $path, array $query = []): string
    {
        $origin = $this->originUrl();
        $normalizedPath = $path === '/' ? '/' : '/'.ltrim($path, '/');

        if ($normalizedPath !== '/') {
            $normalizedPath = rtrim($normalizedPath, '/');
        }

        $url = $origin.$normalizedPath;

        if ($query === []) {
            return $url;
        }

        return $url.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Assemble a public SEO metadata payload with Open Graph and Twitter Card tags.
     *
     * @param  'website'|'article'  $ogType
     * @param  list<SeoBreadcrumbItem>  $breadcrumbs
     * @return SeoPayload
     */
    private function publicPayload(
        string $title,
        string $fullTitle,
        string $description,
        string $robots,
        string $canonical,
        string $ogTitle,
        string $ogType,
        string $image,
        ?string $publishedTime = null,
        array $breadcrumbs = [],
        ?string $preloadImage = null,
    ): array {
        $og = [
            'title' => $ogTitle,
            'description' => $description,
            'type' => $ogType,
            'url' => $canonical,
            'image' => $image,
            'site_name' => $this->appName(),
            'locale' => self::OG_LOCALE,
        ];

        if ($publishedTime !== null && $publishedTime !== '') {
            $og['published_time'] = $publishedTime;
        }

        return [
            'title' => $title,
            'full_title' => $fullTitle,
            'description' => $description,
            'robots' => $robots,
            'canonical' => $canonical,
            'og' => $og,
            'twitter' => [
                'card' => 'summary_large_image',
                'title' => $ogTitle,
                'description' => $description,
                'image' => $image,
            ],
            'breadcrumbs' => $breadcrumbs,
            'preload_image' => $this->resolvePreloadImageUrl($preloadImage),
        ];
    }

    /**
     * Resolve a real above-the-fold image candidate for a priority preload hint.
     */
    private function resolvePreloadImageUrl(?string $candidate): ?string
    {
        if (! is_string($candidate) || trim($candidate) === '' || $this->isPlaceholderImage($candidate)) {
            return null;
        }

        return $this->resolveShareImageUrl($candidate);
    }

    /**
     * Resolve an absolute social-sharing image URL anchored to the configured application origin.
     */
    private function resolveShareImageUrl(?string $candidate = null): string
    {
        $configuredDefault = config('osis.seo.default_image', self::DEFAULT_SHARE_IMAGE_PATH);
        $fallback = is_string($configuredDefault) && trim($configuredDefault) !== ''
            ? trim($configuredDefault)
            : self::DEFAULT_SHARE_IMAGE_PATH;

        $normalizedCandidate = is_string($candidate) ? trim($candidate) : '';

        // Articles without a cover photo fall back to ResolveImageUrl's SVG placeholder;
        // substitute the configured raster social image so scrapers never receive an SVG.
        if ($normalizedCandidate === '' || $this->isPlaceholderImage($normalizedCandidate)) {
            $target = $fallback;
        } else {
            $target = $normalizedCandidate;
        }

        if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
            $parsed = parse_url($target);
            $path = is_array($parsed) ? ($parsed['path'] ?? '') : '';
            $host = is_array($parsed) ? strtolower((string) ($parsed['host'] ?? '')) : '';

            // Rewrite local public/storage asset URLs to the configured canonical origin so
            // spoofed request Host headers or boot-time disk URLs never leak into metadata.
            if ($path !== '' && $this->isLocalAssetPath($path) && $this->isLocalOrRequestHost($host)) {
                return $this->originUrl().$path;
            }

            return $target;
        }

        return $this->originUrl().'/'.ltrim($target, '/');
    }

    /**
     * Determine whether an image candidate points to the generic SVG media placeholder.
     */
    private function isPlaceholderImage(string $candidate): bool
    {
        $path = parse_url($candidate, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return false;
        }

        return ltrim($path, '/') === ResolveImageUrl::PLACEHOLDER_PATH;
    }

    /**
     * Determine whether an image path belongs to locally served application assets or public storage.
     */
    private function isLocalAssetPath(string $path): bool
    {
        $normalized = '/'.ltrim($path, '/');

        return str_starts_with($normalized, '/storage/') || str_starts_with($normalized, '/images/');
    }

    /**
     * Determine whether the parsed image URL host is the local app, public disk, or current request host.
     */
    private function isLocalOrRequestHost(string $host): bool
    {
        if ($host === '') {
            return true;
        }

        $knownHosts = array_filter([
            parse_url((string) config('app.url', ''), PHP_URL_HOST),
            parse_url((string) config('filesystems.disks.public.url', ''), PHP_URL_HOST),
            app()->bound('request') ? request()->getHost() : null,
            'localhost',
            '127.0.0.1',
            '::1',
        ], static fn (mixed $value): bool => is_string($value) && $value !== '');

        return in_array($host, array_map('strtolower', $knownHosts), true);
    }

    /**
     * Resolve the normalized origin (scheme, host, non-standard port, and optional base path)
     * exclusively from `config('app.url')`.
     */
    private function originUrl(): string
    {
        $configured = trim((string) config('app.url', 'http://localhost'));

        if ($configured === '') {
            return 'http://localhost';
        }

        $parsed = parse_url($configured);

        if (! is_array($parsed) || empty($parsed['host'])) {
            return 'http://localhost';
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? 'http'));
        $host = $parsed['host'];

        if (
            app()->isProduction()
            && $scheme !== 'https'
            && ! in_array(strtolower($host), ['localhost', '127.0.0.1', '::1'], true)
        ) {
            $scheme = 'https';
        }

        $port = isset($parsed['port']) ? (int) $parsed['port'] : null;
        $portSuffix = '';

        if ($port !== null && ! (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
            $portSuffix = ':'.$port;
        }

        $basePath = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';

        return "{$scheme}://{$host}{$portSuffix}{$basePath}";
    }

    /**
     * Derive a plain-text, markup-free description from article content.
     */
    private function deriveArticleDescription(string $content, string $fallbackTitle): string
    {
        $plain = $this->sanitizePlainText($content);

        if ($plain === '') {
            return "Publikasi resmi {$fallbackTitle} dari {$this->appName()}.";
        }

        return Str::limit($plain, self::DESCRIPTION_MAX_LENGTH);
    }

    /**
     * Remove HTML/script/style markup and collapse whitespace into clean single-line text.
     */
    private function sanitizePlainText(string $value): string
    {
        $withoutScripts = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $value);
        $stripped = strip_tags(is_string($withoutScripts) ? $withoutScripts : $value);

        return Str::squish($stripped);
    }

    /**
     * Format the document title consistently with the Inertia client title callback.
     */
    private function formatFullTitle(string $title): string
    {
        $appName = $this->appName();

        return $title !== '' ? "{$title} - {$appName}" : $appName;
    }

    /**
     * Resolve the configured application display name.
     */
    private function appName(): string
    {
        $configured = trim((string) config('app.name', self::DEFAULT_APP_NAME));

        return $configured !== '' ? $configured : self::DEFAULT_APP_NAME;
    }
}
