<?php

use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

beforeEach(function () {
    config([
        'app.url' => 'https://osis.smpbq.sch.id',
        'inertia.ssr.enabled' => false,
    ]);
});

/**
 * @return array{
 *     locs: list<string>,
 *     lastmods: array<string, string|null>,
 *     raw: string,
 * }
 */
function parseSitemapXml(string $xml): array
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $loaded = $dom->loadXML($xml);
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    expect($loaded)->toBeTrue()
        ->and($errors)->toBe([]);

    $root = $dom->documentElement;

    expect($root)->not->toBeNull()
        ->and($root?->nodeName)->toBe('urlset')
        ->and($root?->getAttribute('xmlns'))->toBe('http://www.sitemaps.org/schemas/sitemap/0.9');

    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('sm', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    $locs = [];
    $lastmods = [];

    foreach ($xpath->query('//sm:url') ?: [] as $urlNode) {
        $loc = trim((string) $xpath->evaluate('string(sm:loc)', $urlNode));
        $lastmod = trim((string) $xpath->evaluate('string(sm:lastmod)', $urlNode));

        $locs[] = $loc;
        $lastmods[$loc] = $lastmod !== '' ? $lastmod : null;
    }

    return [
        'locs' => $locs,
        'lastmods' => $lastmods,
        'raw' => $xml,
    ];
}

/**
 * @return array{robots: list<string>, canonical: list<string>}
 */
function parseIndexabilityHead(string $html): array
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($dom);
    $robots = [];
    $canonical = [];

    foreach ($xpath->query('//head/meta[@name="robots"]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $robots[] = $node->getAttribute('content');
        }
    }

    foreach ($xpath->query('//head/link[@rel="canonical"]') ?: [] as $node) {
        if ($node instanceof DOMElement) {
            $canonical[] = $node->getAttribute('href');
        }
    }

    return [
        'robots' => $robots,
        'canonical' => $canonical,
    ];
}

test('sitemap is valid database-driven xml with canonical public urls only', function () {
    $division = Division::factory()->create(['name' => 'Divisi Rahasia Sitemap']);
    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Santri Sangat Rahasia',
        'vision_mission' => 'Misi pribadi tidak boleh bocor ke sitemap',
    ]);

    $articles = collect();
    $baseDate = CarbonImmutable::parse('2026-04-01');

    for ($index = 0; $index < 6; $index++) {
        $article = NewsArticle::factory()->create([
            'title' => 'Berita Sitemap '.$index,
            'slug' => 'berita-sitemap-'.$index,
            'published_date' => $baseDate->addDays($index)->toDateString(),
        ]);

        DB::table('news_articles')
            ->where('id', $article->id)
            ->update(['updated_at' => $baseDate->addDays($index)->setTime(8, 0)->toDateTimeString()]);

        $articles->push($article->fresh());
    }

    $scheduled = NewsArticle::factory()->create([
        'title' => 'Berita Terjadwal',
        'slug' => 'berita-terjadwal',
        'published_date' => CarbonImmutable::today()->addDay()->toDateString(),
    ]);

    GalleryItem::factory()->count(13)->create();

    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $parsed = parseSitemapXml((string) $response->getContent());
    $locs = $parsed['locs'];

    $expected = [
        'https://osis.smpbq.sch.id/',
        'https://osis.smpbq.sch.id/berita',
        'https://osis.smpbq.sch.id/berita?page=2',
    ];

    foreach ($articles->sortByDesc('published_date')->values() as $article) {
        $expected[] = 'https://osis.smpbq.sch.id/berita/'.$article->slug;
    }

    $expected[] = 'https://osis.smpbq.sch.id/galeri';
    $expected[] = 'https://osis.smpbq.sch.id/galeri?page=2';

    expect($locs)->toBe($expected)
        ->and(array_unique($locs))->toHaveCount(count($locs))
        ->and($parsed['raw'])->not->toContain('Santri Sangat Rahasia')
        ->and($parsed['raw'])->not->toContain('Divisi Rahasia Sitemap')
        ->and($parsed['raw'])->not->toContain('Misi pribadi')
        ->and($parsed['raw'])->not->toContain($scheduled->slug)
        ->and($parsed['raw'])->not->toContain('page=1')
        ->and($parsed['raw'])->not->toContain('/anggota')
        ->and($parsed['raw'])->not->toContain('/divisi')
        ->and($parsed['raw'])->not->toContain('/login')
        ->and($parsed['raw'])->not->toContain('/admin')
        ->and($parsed['raw'])->not->toContain('/settings')
        ->and($parsed['raw'])->not->toContain('utm_')
        ->and($parsed['raw'])->not->toContain('fbclid');

    $firstArticle = $articles->firstWhere('slug', 'berita-sitemap-5');
    $expectedLastmod = CarbonImmutable::parse('2026-04-06 08:00:00')->toAtomString();

    expect($firstArticle)->not->toBeNull()
        ->and($parsed['lastmods']['https://osis.smpbq.sch.id/berita/berita-sitemap-5'])
        ->toBe($expectedLastmod)
        ->and($parsed['lastmods']['https://osis.smpbq.sch.id/'])->toBeNull();

    $this->get('/berita/'.$scheduled->slug)->assertNotFound();
    $this->get('/berita')->assertOk()->assertDontSee($scheduled->slug, false);
});

test('sitemap handles an empty database safely', function () {
    $response = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

    $parsed = parseSitemapXml((string) $response->getContent());

    expect($parsed['locs'])->toBe([
        'https://osis.smpbq.sch.id/',
        'https://osis.smpbq.sch.id/berita',
        'https://osis.smpbq.sch.id/galeri',
    ]);
});

test('sitemap and robots use configured origin, enforce production https, and ignore host headers', function () {
    $originalEnv = $this->app['env'];
    $this->app['env'] = 'production';
    config(['app.url' => 'http://osis.smpbq.sch.id/']);

    try {
        $sitemapResponse = $this->withHeaders([
            'Host' => 'evil.attacker.test',
            'X-Forwarded-Host' => 'evil.attacker.test',
        ])->get('/sitemap.xml')->assertOk();

        $parsed = parseSitemapXml((string) $sitemapResponse->getContent());

        foreach ($parsed['locs'] as $loc) {
            expect($loc)->toStartWith('https://osis.smpbq.sch.id/')
                ->and($loc)->not->toContain('evil.attacker.test');
        }

        $robotsResponse = $this->withHeaders([
            'Host' => 'evil.attacker.test',
            'X-Forwarded-Host' => 'evil.attacker.test',
        ])->get('/robots.txt')->assertOk();

        expect((string) $robotsResponse->getContent())
            ->toContain('Sitemap: https://osis.smpbq.sch.id/sitemap.xml')
            ->not->toContain('evil.attacker.test');
    } finally {
        $this->app['env'] = $originalEnv;
    }
});

test('robots.txt references the dynamic sitemap and does not disallow noindex routes or public assets', function () {
    $response = $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

    $content = (string) $response->getContent();

    expect($content)
        ->toContain("User-agent: *\n")
        ->toContain("Allow: /\n")
        ->toContain("Sitemap: https://osis.smpbq.sch.id/sitemap.xml\n")
        ->not->toContain('Disallow:')
        ->and(public_path('robots.txt'))->not->toBeFile();

    config(['app.url' => 'https://sekolah.example']);

    $configured = $this->get('/robots.txt')->assertOk();

    expect((string) $configured->getContent())
        ->toContain('Sitemap: https://sekolah.example/sitemap.xml');
});

test('public, noindex, and private routes emit consistent indexability directives and headers', function () {
    $division = Division::factory()->create(['name' => 'Keagamaan']);
    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Ahmad Fauzan',
    ]);
    $article = NewsArticle::factory()->create([
        'title' => 'Berita Indexable',
        'slug' => 'berita-indexable',
        'published_date' => CarbonImmutable::today()->subDay()->toDateString(),
    ]);
    GalleryItem::factory()->create();

    $publicRoutes = [
        '/' => 'index, follow',
        '/berita' => 'index, follow',
        '/berita/'.$article->slug => 'index, follow',
        '/galeri' => 'index, follow',
        '/anggota' => 'noindex, follow',
        '/anggota?q=Ahmad&gender=male&division_id='.$division->id.'&utm_source=test' => 'noindex, follow',
        '/divisi' => 'noindex, follow',
    ];

    foreach ($publicRoutes as $path => $expectedRobots) {
        $response = $this->get($path)->assertOk();
        $head = parseIndexabilityHead((string) $response->getContent());

        expect($head['robots'])->toBe([$expectedRobots]);

        if ($expectedRobots === 'noindex, follow') {
            $response->assertHeader('X-Robots-Tag', 'noindex, follow');
        }
    }

    $loginResponse = $this->get(route('login'))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $loginHead = parseIndexabilityHead((string) $loginResponse->getContent());

    expect($loginHead['robots'])->toBe(['noindex, nofollow'])
        ->and($loginHead['canonical'])->toBe([]);

    $this->get('/admin')->assertRedirect(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/settings/profile')->assertRedirect(route('login'))->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $admin = User::factory()->withTwoFactor()->create();

    $adminResponse = $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('admin.dashboard', absolute: false))
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $adminHead = parseIndexabilityHead((string) $adminResponse->getContent());

    expect($adminHead['robots'])->toBe(['noindex, nofollow'])
        ->and($adminHead['canonical'])->toBe([]);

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
    $twoFactorHead = parseIndexabilityHead((string) $twoFactorResponse->getContent());

    expect($twoFactorHead['robots'])->toBe(['noindex, nofollow']);
});
