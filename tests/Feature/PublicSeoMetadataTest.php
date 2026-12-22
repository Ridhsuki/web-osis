<?php

use App\Actions\Homepage\ActivateMediaSlot;
use App\Enums\Gender;
use App\Enums\HomepagePosition;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

/**
 * Parse raw HTTP HTML `<head>` metadata tags using DOMDocument/DOMXPath so tests
 * verify actual crawler-visible server output without relying on client hydration.
 *
 * @return array{
 *     title: list<string>,
 *     canonical: list<string>,
 *     meta_name: array<string, list<string>>,
 *     meta_property: array<string, list<string>>,
 *     preload_images: list<array{href: string, fetchpriority: string}>,
 * }
 */
function parseRawHtmlHead(string $html): array
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($dom);

    $titles = [];
    foreach ($xpath->query('//head/title') ?: [] as $node) {
        $titles[] = trim($node->textContent);
    }

    $canonicals = [];
    foreach ($xpath->query('//head/link[@rel="canonical"]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $canonicals[] = $node->getAttribute('href');
        }
    }

    $metaByName = [];
    foreach ($xpath->query('//head/meta[@name]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $name = $node->getAttribute('name');
            $metaByName[$name][] = $node->getAttribute('content');
        }
    }

    $metaByProperty = [];
    foreach ($xpath->query('//head/meta[@property]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $property = $node->getAttribute('property');
            $metaByProperty[$property][] = $node->getAttribute('content');
        }
    }

    $preloadImages = [];
    foreach ($xpath->query('//head/link[@rel="preload"][@as="image"]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $preloadImages[] = [
                'href' => $node->getAttribute('href'),
                'fetchpriority' => $node->getAttribute('fetchpriority'),
            ];
        }
    }

    return [
        'title' => $titles,
        'canonical' => $canonicals,
        'meta_name' => $metaByName,
        'meta_property' => $metaByProperty,
        'preload_images' => $preloadImages,
    ];
}

beforeEach(function () {
    config([
        'app.url' => 'https://osis.smpbq.sch.id',
        'inertia.ssr.enabled' => false,
    ]);
});

test('public pages emit unique crawler-visible titles, descriptions, canonicals, and social tags in raw html', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/hero-utama.jpg', 'hero-bytes');
    Storage::disk('public')->put('osis/news/berita-utama.jpg', 'news-bytes');

    $hero = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Utama',
        'image_path' => 'osis/homepage/hero-utama.jpg',
    ]);
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $hero);

    $division = Division::factory()->create(['name' => 'Divisi Humas']);
    Member::factory()->male()->create([
        'division_id' => $division->id,
        'name' => 'Santri Rahasia Publik',
        'vision_mission' => 'Misi pribadi santri tidak boleh muncul di metadata',
    ]);

    $article = NewsArticle::factory()->create([
        'title' => 'Pelantikan Pengurus OSIS 2026',
        'slug' => 'pelantikan-pengurus-osis-2026',
        'content' => 'Pembentukan kepengurusan baru untuk masa bakti 2026/2027 di aula utama sekolah.',
        'image_path' => 'osis/news/berita-utama.jpg',
        'published_date' => '2026-04-12',
    ]);

    GalleryItem::factory()->create(['title' => 'Dokumentasi Pelantikan']);

    $expectedPages = [
        '/' => [
            'title' => 'Beranda - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'og_image' => 'https://osis.smpbq.sch.id/storage/osis/homepage/hero-utama.jpg',
        ],
        '/divisi' => [
            'title' => 'Divisi - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/divisi',
            'robots' => 'noindex, follow',
            'og_type' => 'website',
            'og_image' => 'https://osis.smpbq.sch.id/images/og-default.png',
        ],
        '/anggota' => [
            'title' => 'Anggota - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/anggota',
            'robots' => 'noindex, follow',
            'og_type' => 'website',
            'og_image' => 'https://osis.smpbq.sch.id/images/og-default.png',
        ],
        '/berita' => [
            'title' => 'Berita - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/berita',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'og_image' => 'https://osis.smpbq.sch.id/images/og-default.png',
        ],
        '/berita/pelantikan-pengurus-osis-2026' => [
            'title' => 'Pelantikan Pengurus OSIS 2026 - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/berita/pelantikan-pengurus-osis-2026',
            'robots' => 'index, follow',
            'og_type' => 'article',
            'og_image' => 'https://osis.smpbq.sch.id/storage/osis/news/berita-utama.jpg',
        ],
        '/galeri' => [
            'title' => 'Galeri - OSIS SMP Baitul Quran Yogyakarta',
            'canonical' => 'https://osis.smpbq.sch.id/galeri',
            'robots' => 'index, follow',
            'og_type' => 'website',
            'og_image' => 'https://osis.smpbq.sch.id/images/og-default.png',
        ],
    ];

    $observedTitles = [];
    $observedDescriptions = [];

    foreach ($expectedPages as $path => $expected) {
        $response = $this->get($path)->assertOk();
        $html = (string) $response->getContent();
        $head = parseRawHtmlHead($html);

        expect($head['title'])->toBe([$expected['title']])
            ->and($head['canonical'])->toBe([$expected['canonical']])
            ->and($head['meta_name']['robots'] ?? [])->toBe([$expected['robots']])
            ->and($head['meta_name']['application-name'] ?? [])->toBe(['OSIS SMP Baitul Quran Yogyakarta'])
            ->and($head['meta_name']['description'] ?? [])->toHaveCount(1)
            ->and($head['meta_property']['og:type'] ?? [])->toBe([$expected['og_type']])
            ->and($head['meta_property']['og:url'] ?? [])->toBe([$expected['canonical']])
            ->and($head['meta_property']['og:image'] ?? [])->toBe([$expected['og_image']])
            ->and($head['meta_property']['og:site_name'] ?? [])->toBe(['OSIS SMP Baitul Quran Yogyakarta'])
            ->and($head['meta_property']['og:locale'] ?? [])->toBe(['id_ID'])
            ->and($head['meta_property']['og:title'] ?? [])->toHaveCount(1)
            ->and($head['meta_property']['og:description'] ?? [])->toHaveCount(1)
            ->and($head['meta_name']['twitter:card'] ?? [])->toBe(['summary_large_image'])
            ->and($head['meta_name']['twitter:title'] ?? [])->toHaveCount(1)
            ->and($head['meta_name']['twitter:description'] ?? [])->toHaveCount(1)
            ->and($head['meta_name']['twitter:image'] ?? [])->toBe([$expected['og_image']]);

        expect(filter_var($expected['og_image'], FILTER_VALIDATE_URL))->not->toBeFalse();

        if ($path === '/berita/pelantikan-pengurus-osis-2026') {
            expect($head['meta_property']['article:published_time'] ?? [])->toBe(['2026-04-12'])
                ->and($head['meta_name']['description'][0])->toContain('Pembentukan kepengurusan baru');
        } else {
            expect($head['meta_property']['article:published_time'] ?? [])->toBe([]);
        }

        if (in_array($path, ['/divisi', '/anggota'], true)) {
            $response->assertHeader('X-Robots-Tag', 'noindex, follow');
            expect($head['meta_name']['description'][0])->not->toContain('Santri Rahasia Publik')
                ->and($head['meta_name']['description'][0])->not->toContain('Misi pribadi santri')
                ->and($head['meta_property']['og:image'][0])->not->toContain('members');
        }

        $observedTitles[] = $head['title'][0];
        $observedDescriptions[] = $head['meta_name']['description'][0];
    }

    expect(array_unique($observedTitles))->toHaveCount(count($expectedPages))
        ->and(array_unique($observedDescriptions))->toHaveCount(count($expectedPages));
});

test('homepage and article detail fall back to the default raster og image when media is absent or missing', function () {
    Storage::fake('public');

    $articleWithoutCover = NewsArticle::factory()->withoutImage()->create([
        'title' => 'Artikel Tanpa Sampul',
        'slug' => 'artikel-tanpa-sampul',
        'content' => 'Isi berita tanpa gambar sampul.',
    ]);
    $articleWithMissingFile = NewsArticle::factory()->create([
        'title' => 'Artikel File Hilang',
        'slug' => 'artikel-file-hilang',
        'content' => 'Isi berita dengan file hilang.',
        'image_path' => 'osis/news/tidak-ada.jpg',
    ]);

    $expectedFallback = 'https://osis.smpbq.sch.id/images/og-default.png';

    foreach ([
        '/',
        route('news.show', $articleWithoutCover, absolute: false),
        route('news.show', $articleWithMissingFile, absolute: false),
    ] as $path) {
        $html = (string) $this->get($path)->assertOk()->getContent();
        $head = parseRawHtmlHead($html);

        expect($head['meta_property']['og:image'] ?? [])->toBe([$expectedFallback])
            ->and($head['meta_name']['twitter:image'] ?? [])->toBe([$expectedFallback])
            ->and($head['preload_images'])->toBe([]);
    }

    // Active banner media takes precedence on homepage when hero slot is empty
    Storage::disk('public')->put('osis/homepage/banner-cadangan.jpg', 'banner-bytes');
    $banner = HomepageMedia::factory()->banner()->create([
        'title' => 'Banner Cadangan',
        'image_path' => 'osis/homepage/banner-cadangan.jpg',
    ]);
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Banner, $banner);

    $bannerHead = parseRawHtmlHead((string) $this->get('/')->assertOk()->getContent());
    expect($bannerHead['meta_property']['og:image'] ?? [])
        ->toBe(['https://osis.smpbq.sch.id/storage/osis/homepage/banner-cadangan.jpg']);
});

test('public pages preload their above-the-fold image with high priority in raw html', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/hero-preload.jpg', 'hero-bytes');
    Storage::disk('public')->put('osis/news/news-preload.jpg', 'news-bytes');
    Storage::disk('public')->put('osis/gallery/gallery-preload.jpg', 'gallery-bytes');
    Storage::disk('public')->put('osis/members/member-preload.jpg', 'member-bytes');

    $hero = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Preload',
        'image_path' => 'osis/homepage/hero-preload.jpg',
    ]);
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $hero);

    $division = Division::factory()->create(['name' => 'Divisi Preload']);
    Member::factory()->withPhoto('osis/members/member-preload.jpg')->create([
        'division_id' => $division->id,
        'name' => 'Anggota Preload',
    ]);
    $article = NewsArticle::factory()->create([
        'title' => 'Berita Preload',
        'slug' => 'berita-preload',
        'content' => 'Konten berita preload.',
        'image_path' => 'osis/news/news-preload.jpg',
        'published_date' => '2026-04-12',
    ]);
    GalleryItem::factory()->create([
        'title' => 'Galeri Preload',
        'image_path' => 'osis/gallery/gallery-preload.jpg',
    ]);

    $expectedPreloads = [
        '/' => 'https://osis.smpbq.sch.id/storage/osis/homepage/hero-preload.jpg',
        '/berita' => 'https://osis.smpbq.sch.id/storage/osis/news/news-preload.jpg',
        route('news.show', $article, absolute: false) => 'https://osis.smpbq.sch.id/storage/osis/news/news-preload.jpg',
        '/galeri' => 'https://osis.smpbq.sch.id/storage/osis/gallery/gallery-preload.jpg',
        '/anggota' => 'https://osis.smpbq.sch.id/storage/osis/members/member-preload.jpg',
    ];

    foreach ($expectedPreloads as $path => $expectedHref) {
        $head = parseRawHtmlHead((string) $this->get($path)->assertOk()->getContent());

        expect($head['preload_images'])->toBe([[
            'href' => $expectedHref,
            'fetchpriority' => 'high',
        ]]);
    }

    $divisionHead = parseRawHtmlHead((string) $this->get('/divisi')->assertOk()->getContent());
    expect($divisionHead['preload_images'])->toBe([]);
});

test('default social preview image exists as a 1200x630 png and seo default override works safely', function () {
    $ogPath = public_path('images/og-default.png');
    expect($ogPath)->toBeFile();

    $info = getimagesize($ogPath);
    expect($info)->not->toBeFalse()
        ->and($info[0])->toBe(1200)
        ->and($info[1])->toBe(630)
        ->and($info['mime'])->toBe('image/png')
        ->and(config('osis.seo.default_image'))->toBe('images/og-default.png');

    config(['osis.seo.default_image' => 'images/custom-share.png']);
    $relativeOverride = parseRawHtmlHead(
        (string) $this->withHeaders(['Host' => 'evil.attacker.test'])
            ->get('/berita')
            ->assertOk()
            ->getContent(),
    );
    expect($relativeOverride['meta_property']['og:image'] ?? [])
        ->toBe(['https://osis.smpbq.sch.id/images/custom-share.png'])
        ->and($relativeOverride['meta_name']['twitter:image'] ?? [])
        ->toBe(['https://osis.smpbq.sch.id/images/custom-share.png']);

    config(['osis.seo.default_image' => 'https://cdn.smpbq.sch.id/seo/default.png']);
    $absoluteOverride = parseRawHtmlHead((string) $this->get('/galeri')->assertOk()->getContent());
    expect($absoluteOverride['meta_property']['og:image'] ?? [])
        ->toBe(['https://cdn.smpbq.sch.id/seo/default.png']);
});

test('osis brand favicons replace starter icons with valid formats and dimensions', function () {
    $faviconSvg = public_path('favicon.svg');
    $faviconIco = public_path('favicon.ico');
    $appleTouchIcon = public_path('apple-touch-icon.png');

    expect($faviconSvg)->toBeFile()
        ->and($faviconIco)->toBeFile()
        ->and($appleTouchIcon)->toBeFile();

    $svgContent = (string) file_get_contents($faviconSvg);
    expect($svgContent)
        ->toContain('viewBox="0 0 120 120"')
        ->toContain('balqis')
        ->toContain("Pesantren Baitul Qur'an Islamic School")
        ->not->toContain('#FF2D20');

    $appleInfo = getimagesize($appleTouchIcon);
    expect($appleInfo)->not->toBeFalse()
        ->and($appleInfo[0])->toBe(180)
        ->and($appleInfo[1])->toBe(180)
        ->and($appleInfo['mime'])->toBe('image/png');

    $icoBytes = (string) file_get_contents($faviconIco);
    $icoHeader = unpack('vreserved/vtype/vcount', substr($icoBytes, 0, 6));
    expect($icoHeader)->not->toBeFalse()
        ->and($icoHeader['reserved'])->toBe(0)
        ->and($icoHeader['type'])->toBe(1)
        ->and($icoHeader['count'])->toBeGreaterThanOrEqual(2);

    $html = (string) $this->get('/')->assertOk()->getContent();
    expect($html)
        ->toContain('<link rel="icon" href="/favicon.ico" sizes="any">')
        ->toContain('<link rel="icon" href="/favicon.svg" type="image/svg+xml">')
        ->toContain('<link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">');
});

test('article metadata strips html markup and safely escapes special characters', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Rapat "Kerja" & Evaluasi <strong>OSIS</strong>',
        'slug' => 'rapat-kerja-evaluasi-osis',
        'content' => "<p>Paragraf pembuka.</p>\n<script>alert('xss')</script>\n<strong>Agenda & Target</strong> tahunan.",
    ]);

    $html = (string) $this->get(route('news.show', $article, absolute: false))->assertOk()->getContent();
    $head = parseRawHtmlHead($html);

    expect($head['title'][0])->toBe('Rapat "Kerja" & Evaluasi OSIS - OSIS SMP Baitul Quran Yogyakarta')
        ->and($head['meta_name']['description'][0])
        ->not->toContain('<p>')
        ->not->toContain('<script>')
        ->not->toContain('<strong>')
        ->not->toContain("alert('xss')")
        ->toContain('Paragraf pembuka.')
        ->toContain('Agenda & Target tahunan.')
        ->and($html)->not->toContain("<script>alert('xss')</script>")
        ->and($html)->toContain('Rapat &quot;Kerja&quot; &amp; Evaluasi OSIS');
});

test('paginated listing routes emit self-referencing canonicals and drop redundant page=1 or tracking parameters', function () {
    Division::factory()->count(8)->create();
    NewsArticle::factory()->count(6)->create();
    GalleryItem::factory()->count(14)->create();

    $division = Division::query()->firstOrFail();
    Member::factory()->count(15)->create([
        'division_id' => $division->id,
        'gender' => Gender::Male,
    ]);

    // Page 2 self-canonicalizes
    foreach (['/divisi', '/anggota', '/berita', '/galeri'] as $basePath) {
        $pageTwoHtml = (string) $this->get("{$basePath}?page=2&utm_source=ig&fbclid=abc")->assertOk()->getContent();
        $pageTwoHead = parseRawHtmlHead($pageTwoHtml);

        expect($pageTwoHead['canonical'])->toBe(["https://osis.smpbq.sch.id{$basePath}?page=2"])
            ->and($pageTwoHead['meta_property']['og:url'] ?? [])->toBe(["https://osis.smpbq.sch.id{$basePath}?page=2"])
            ->and($pageTwoHead['title'][0])->toContain('Halaman 2');

        // Page 1, zero, negative, non-numeric, and tracking params normalize to base URL
        foreach (["{$basePath}?page=1", "{$basePath}?page=0", "{$basePath}?page=-2", "{$basePath}?page=abc", "{$basePath}?utm_medium=wa&gclid=xyz"] as $duplicateUrl) {
            $head = parseRawHtmlHead((string) $this->get($duplicateUrl)->assertOk()->getContent());

            expect($head['canonical'])->toBe(["https://osis.smpbq.sch.id{$basePath}"])
                ->and($head['meta_property']['og:url'] ?? [])->toBe(["https://osis.smpbq.sch.id{$basePath}"]);
        }
    }
});

test('member directory canonicals preserve valid normalized filters, drop invalid/tracking params, and keep noindex', function () {
    $division = Division::factory()->create(['name' => 'Keagamaan']);
    Member::factory()->count(15)->create([
        'division_id' => $division->id,
        'name' => 'Ahmad Fauzan',
        'gender' => Gender::Male,
    ]);

    $url = "/anggota?q=Ahmad&gender=male&division_id={$division->id}&utm_source=newsletter&fbclid=999&evil=1&page=2";
    $response = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
    $head = parseRawHtmlHead((string) $response->getContent());

    $expectedCanonical = "https://osis.smpbq.sch.id/anggota?division_id={$division->id}&gender=male&q=Ahmad&page=2";

    expect($head['canonical'])->toBe([$expectedCanonical])
        ->and($head['meta_property']['og:url'] ?? [])->toBe([$expectedCanonical])
        ->and($head['meta_name']['robots'] ?? [])->toBe(['noindex, follow'])
        ->and($head['title'][0])->not->toContain('Ahmad')
        ->and($head['meta_name']['description'][0])->not->toContain('Ahmad');

    // Invalid filter values are ignored and omitted from canonical
    $invalidHead = parseRawHtmlHead(
        (string) $this->get('/anggota?division_id=999999&gender=invalid&q=%20%20&utm_campaign=test')
            ->assertOk()
            ->getContent(),
    );

    expect($invalidHead['canonical'])->toBe(['https://osis.smpbq.sch.id/anggota'])
        ->and($invalidHead['meta_name']['robots'] ?? [])->toBe(['noindex, follow']);
});

test('uppercase news slugs and tracking parameters normalize canonical to persisted lowercase slug', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Lomba Tahfidz',
        'slug' => 'lomba-tahfidz',
    ]);

    $head = parseRawHtmlHead(
        (string) $this->get('/berita/LOMBA-TAHFIDZ?utm_source=share&fbclid=123')->assertOk()->getContent(),
    );

    expect($head['canonical'])->toBe(["https://osis.smpbq.sch.id/berita/{$article->slug}"])
        ->and($head['meta_property']['og:url'] ?? [])->toBe(["https://osis.smpbq.sch.id/berita/{$article->slug}"]);
});

test('canonical and social urls ignore arbitrary incoming host headers and enforce production https', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/news/host-check.jpg', 'bytes');

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Host Aman',
        'slug' => 'berita-host-aman',
        'image_path' => 'osis/news/host-check.jpg',
    ]);

    $originalEnv = $this->app['env'];
    $this->app['env'] = 'production';
    config(['app.url' => 'http://osis.smpbq.sch.id/']);

    try {
        $response = $this->withHeaders([
            'Host' => 'evil.attacker.test',
            'X-Forwarded-Host' => 'evil.attacker.test',
        ])->get('/berita/berita-host-aman')->assertOk();

        $html = (string) $response->getContent();
        $head = parseRawHtmlHead($html);

        expect($head['canonical'])->toBe(['https://osis.smpbq.sch.id/berita/berita-host-aman'])
            ->and($head['meta_property']['og:url'] ?? [])->toBe(['https://osis.smpbq.sch.id/berita/berita-host-aman'])
            ->and($head['meta_property']['og:image'] ?? [])->toBe(['https://osis.smpbq.sch.id/storage/osis/news/host-check.jpg'])
            ->and($head['meta_name']['twitter:image'] ?? [])->toBe(['https://osis.smpbq.sch.id/storage/osis/news/host-check.jpg'])
            ->and($head['canonical'][0])->not->toContain('evil.attacker.test')
            ->and($head['meta_property']['og:image'][0])->not->toContain('evil.attacker.test');
    } finally {
        $this->app['env'] = $originalEnv;
    }
});

test('authentication, settings, and admin routes emit noindex in initial html and preserve auth redirects', function () {
    // Guest access to login emits noindex, nofollow with zero social/canonical tags
    $loginResponse = $this->get(route('login'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $loginHead = parseRawHtmlHead((string) $loginResponse->getContent());

    expect($loginHead['title'])->toBe(['Masuk Admin - OSIS SMP Baitul Quran Yogyakarta'])
        ->and($loginHead['meta_name']['robots'] ?? [])->toBe(['noindex, nofollow'])
        ->and($loginHead['canonical'])->toBe([])
        ->and($loginHead['meta_property'])->toBe([])
        ->and($loginHead['meta_name']['twitter:card'] ?? [])->toBe([]);

    // Guest access to protected routes still redirects to login
    $this->get('/admin')->assertRedirect(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/settings/profile')->assertRedirect(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get(route('password.confirm'))->assertRedirect(route('login'));

    $admin = User::factory()->withTwoFactor()->create();

    $authenticatedPrivateRoutes = [
        route('admin.dashboard', absolute: false) => 'Dashboard Admin - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.homepage-media.index', absolute: false) => 'Beranda Media - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.pillars.index', absolute: false) => 'Pilar - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.divisions.index', absolute: false) => 'Divisi - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.members.index', absolute: false) => 'Anggota - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.news.index', absolute: false) => 'Berita - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.gallery.index', absolute: false) => 'Galeri - OSIS SMP Baitul Quran Yogyakarta',
        route('admin.finance.index', absolute: false) => 'Dana OSIS - OSIS SMP Baitul Quran Yogyakarta',
        route('profile.edit', absolute: false) => 'Pengaturan Profil - OSIS SMP Baitul Quran Yogyakarta',
        route('security.edit', absolute: false) => 'Pengaturan Keamanan - OSIS SMP Baitul Quran Yogyakarta',
        route('password.confirm', absolute: false) => 'Konfirmasi Kata Sandi - OSIS SMP Baitul Quran Yogyakarta',
    ];

    foreach ($authenticatedPrivateRoutes as $path => $expectedTitle) {
        $response = $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get($path)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $head = parseRawHtmlHead((string) $response->getContent());

        expect($head['title'])->toBe([$expectedTitle])
            ->and($head['meta_name']['robots'] ?? [])->toBe(['noindex, nofollow'])
            ->and($head['canonical'])->toBe([])
            ->and($head['meta_property'])->toBe([])
            ->and($head['meta_name']['twitter:card'] ?? [])->toBe([]);
    }

    // Two-factor challenge emits noindex, nofollow when session challenge is active
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
    Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true]);

    $this->post(route('logout'));

    $this->post(route('login'), [
        'username' => $admin->username,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));

    $twoFactorResponse = $this->get(route('two-factor.login'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $twoFactorHead = parseRawHtmlHead((string) $twoFactorResponse->getContent());

    expect($twoFactorHead['title'])->toBe(['Autentikasi Dua Faktor - OSIS SMP Baitul Quran Yogyakarta'])
        ->and($twoFactorHead['meta_name']['robots'] ?? [])->toBe(['noindex, nofollow'])
        ->and($twoFactorHead['canonical'])->toBe([]);
});

test('public error pages emit noindex in raw html and headers without social metadata', function () {
    $response = $this->get('/halaman-seo-tidak-ditemukan')
        ->assertStatus(404)
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertInertia(fn (Assert $page) => $page
            ->component('errors/error')
            ->where('status', 404)
            ->where('seo.robots', 'noindex, nofollow'),
        );

    $head = parseRawHtmlHead((string) $response->getContent());

    expect($head['title'])->toBe(['404 - Halaman tidak ditemukan - OSIS SMP Baitul Quran Yogyakarta'])
        ->and($head['meta_name']['robots'] ?? [])->toBe(['noindex, nofollow'])
        ->and($head['canonical'])->toBe([])
        ->and($head['meta_property'])->toBe([]);
});

test('blade x-inertia head keys match react SeoHead head-key attributes without duplicate tags', function () {
    $blade = (string) file_get_contents(resource_path('views/app.blade.php'));
    $seoHead = (string) file_get_contents(resource_path('js/components/seo-head.tsx'));
    $appTsx = (string) file_get_contents(resource_path('js/app.tsx'));

    $sharedKeys = [
        'description',
        'robots',
        'canonical',
        'og:title',
        'og:description',
        'og:type',
        'og:url',
        'og:image',
        'og:site_name',
        'og:locale',
        'article:published_time',
        'twitter:card',
        'twitter:title',
        'twitter:description',
        'twitter:image',
        'breadcrumb-jsonld',
    ];

    foreach ($sharedKeys as $key) {
        expect($blade)->toContain("data-inertia=\"{$key}\"")
            ->and($seoHead)->toContain("head-key=\"{$key}\"");
    }

    expect($blade)->toContain('data-inertia="application-name"')
        ->and($appTsx)->toContain('data-inertia="application-name"')
        ->and($seoHead)->not->toContain('<>')
        ->and($seoHead)->toContain('<Head title={resolvedTitle}>');
});
