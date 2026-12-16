<?php

use App\Actions\Media\ResolveImageUrl;
use App\Actions\Search\BuildPublicSearchIndex;
use App\Enums\Gender;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('public routes share empty search index groups when database has no records', function () {
    $publicUrls = [
        route('home'),
        route('divisions.index'),
        route('members.index'),
        route('news.index'),
        route('gallery.index'),
    ];

    foreach ($publicUrls as $url) {
        $this->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('publicSearch.divisions', [])
                ->where('publicSearch.members', [])
                ->where('publicSearch.news', []),
            );
    }
});

test('public search index includes full ordered datasets, search_text matching fields, exact urls, and excludes sensitive data', function () {
    Storage::fake('public');

    $admin = User::factory()->create([
        'name' => 'Rahasia Pengelola',
        'username' => 'adminrahasia',
        'email' => 'admin-rahasia@example.test',
    ]);

    FinanceTransaction::factory()->create([
        'description' => 'Transaksi Kas Rahasia',
        'category' => 'Kategori Rahasia',
    ]);

    $divisionSecond = Division::factory()->create([
        'name' => 'Divisi Kedua',
        'sort_order' => 2,
    ]);
    $divisionFirst = Division::factory()->create([
        'name' => 'Divisi Pertama',
        'sort_order' => 1,
    ]);
    $tiedDivisions = Division::factory()->count(4)->create([
        'sort_order' => 3,
    ]);

    Storage::disk('public')->put('osis/members/rayyan.jpg', 'image-bytes');

    $memberWithPhoto = Member::factory()->create([
        'division_id' => $divisionFirst->id,
        'name' => 'Rayyan Al-Fatih',
        'gender' => Gender::Male,
        'photo_path' => 'osis/members/rayyan.jpg',
        'vision_mission' => "Visi: Penguatan Tahfidz\nMisi: Program Murojaah Harian",
    ]);

    $memberMissingPhoto = Member::factory()->create([
        'division_id' => $divisionSecond->id,
        'name' => 'Aisyah Azzahra',
        'gender' => Gender::Female,
        'photo_path' => 'osis/members/missing.jpg',
        'vision_mission' => 'Misi anggota akhwat untuk literasi pelajar',
    ]);

    Member::factory()->count(4)->create([
        'division_id' => $divisionFirst->id,
    ]);

    $olderNews = NewsArticle::factory()->create([
        'title' => 'Berita Lama OSIS',
        'slug' => 'berita-lama-osis',
        'content' => 'Isi berita lama mengenai persiapan olimpiade sains tingkat provinsi.',
        'image_path' => 'osis/news/lama.jpg',
        'published_date' => '2026-01-10',
    ]);

    $newerNews = NewsArticle::factory()->create([
        'title' => 'Berita Terbaru OSIS',
        'slug' => 'berita-terbaru-osis',
        'content' => "Paragraf pertama artikel.\n\nParagraf kedua membahas kaligrafi kontemporer.",
        'image_path' => 'osis/news/terbaru.jpg',
        'published_date' => '2026-02-20',
    ]);

    $tiedNews = NewsArticle::factory()->count(4)->create([
        'published_date' => '2026-01-15',
    ]);

    GalleryItem::factory()->create([
        'title' => 'Galeri Tidak Masuk Pencarian',
    ]);

    $publicUrls = [
        route('home'),
        route('divisions.index'),
        route('members.index'),
        route('news.index'),
        route('news.show', $newerNews),
        route('gallery.index'),
    ];

    foreach ($publicUrls as $url) {
        $response = $this->get($url)->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->where('auth.user', null)
            ->has('publicSearch', fn (Assert $search) => $search
                ->hasAll(['divisions', 'members', 'news']),
            )
            ->has('publicSearch.divisions', 6)
            ->has('publicSearch.members', 6)
            ->has('publicSearch.news', 6)
            ->where('publicSearch.divisions.0.id', $divisionFirst->id)
            ->where('publicSearch.divisions.0.name', 'Divisi Pertama')
            ->where('publicSearch.divisions.0.url', '/divisi#divisi-'.$divisionFirst->id)
            ->where('publicSearch.divisions.1.id', $divisionSecond->id)
            ->where('publicSearch.divisions.2.id', $tiedDivisions[0]->id)
            ->where('publicSearch.divisions.5.id', $tiedDivisions[3]->id)
            ->has('publicSearch.divisions.0', fn (Assert $item) => $item
                ->hasAll(['id', 'name', 'url'])
                ->missing('sort_order')
                ->missing('name_key')
                ->missing('created_at')
                ->missing('updated_at'),
            )
            ->where('publicSearch.members.0.id', $memberWithPhoto->id)
            ->where('publicSearch.members.0.name', 'Rayyan Al-Fatih')
            ->where('publicSearch.members.0.gender_label', 'Ikhwan')
            ->where('publicSearch.members.0.photo_url', Storage::disk('public')->url('osis/members/rayyan.jpg'))
            ->where('publicSearch.members.0.url', '/anggota?q=Rayyan%20Al-Fatih')
            ->where('publicSearch.members.0.search_text', 'visi: penguatan tahfidz misi: program murojaah harian')
            ->where('publicSearch.members.1.id', $memberMissingPhoto->id)
            ->where('publicSearch.members.1.gender_label', 'Akhwat')
            ->where('publicSearch.members.1.photo_url', asset(ResolveImageUrl::PLACEHOLDER_PATH))
            ->where('publicSearch.members.1.search_text', 'misi anggota akhwat untuk literasi pelajar')
            ->has('publicSearch.members.0', fn (Assert $item) => $item
                ->hasAll(['id', 'name', 'gender_label', 'photo_url', 'url', 'search_text'])
                ->missing('photo_path')
                ->missing('vision_mission')
                ->missing('gender')
                ->missing('division_id')
                ->missing('created_at')
                ->missing('updated_at'),
            )
            ->where('publicSearch.news.0.id', $newerNews->id)
            ->where('publicSearch.news.0.title', 'Berita Terbaru OSIS')
            ->where('publicSearch.news.0.slug', 'berita-terbaru-osis')
            ->where('publicSearch.news.0.url', '/berita/berita-terbaru-osis')
            ->where('publicSearch.news.0.search_text', 'paragraf pertama artikel. paragraf kedua membahas kaligrafi kontemporer.')
            ->where('publicSearch.news.1.id', $tiedNews[3]->id)
            ->where('publicSearch.news.4.id', $tiedNews[0]->id)
            ->where('publicSearch.news.5.id', $olderNews->id)
            ->where('publicSearch.news.5.search_text', 'isi berita lama mengenai persiapan olimpiade sains tingkat provinsi.')
            ->has('publicSearch.news.0', fn (Assert $item) => $item
                ->hasAll(['id', 'title', 'slug', 'url', 'search_text'])
                ->missing('content')
                ->missing('image_path')
                ->missing('published_date')
                ->missing('created_at')
                ->missing('updated_at'),
            ),
        );

        $serializedSearch = json_encode(
            $response->viewData('page')['props']['publicSearch'],
            JSON_UNESCAPED_UNICODE,
        );

        expect($serializedSearch)
            ->not->toContain('osis/members/rayyan.jpg')
            ->not->toContain('osis/news/lama.jpg')
            ->not->toContain('Galeri Tidak Masuk Pencarian')
            ->not->toContain('vision_mission')
            ->not->toContain('photo_path')
            ->not->toContain('Transaksi Kas Rahasia')
            ->not->toContain($admin->email)
            ->not->toContain($admin->username);
    }
});

test('member search_text preserves vision_mission terms absent from member name without exposing raw column', function () {
    $division = Division::factory()->create();

    $member = Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Ahmad Fauzi',
        'gender' => Gender::Male,
        'vision_mission' => "  Memajukan   Ekstrakurikuler\tRobotika\n\ndan   Riset Muda.  ",
    ]);

    $index = app(BuildPublicSearchIndex::class)->handle();
    $indexedMember = collect($index['members'])->firstWhere('id', $member->id);

    expect($indexedMember)
        ->not->toBeNull()
        ->and($indexedMember['name'])->toBe('Ahmad Fauzi')
        ->and($indexedMember['name'])->not->toContain('Robotika')
        ->and($indexedMember['search_text'])->toBe('memajukan ekstrakurikuler robotika dan riset muda.')
        ->and(array_key_exists('vision_mission', $indexedMember))->toBeFalse();
});

test('news search_text preserves body content terms absent from article title without exposing raw content column', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Rapat Koordinasi Awal Semester',
        'slug' => 'rapat-koordinasi-awal-semester',
        'content' => 'Agenda membahas pembagian jadwal piket perpustakaan dan lomba pidato.',
    ]);

    $index = app(BuildPublicSearchIndex::class)->handle();
    $indexedNews = collect($index['news'])->firstWhere('id', $article->id);

    expect($indexedNews)
        ->not->toBeNull()
        ->and($indexedNews['title'])->toBe('Rapat Koordinasi Awal Semester')
        ->and($indexedNews['title'])->not->toContain('Perpustakaan')
        ->and($indexedNews['search_text'])->toContain('perpustakaan')
        ->and($indexedNews['search_text'])->toContain('lomba pidato')
        ->and(array_key_exists('content', $indexedNews))->toBeFalse();
});

test('public search index is not shared or queried on auth, admin, or settings pages', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create();
    Member::factory()->create(['division_id' => $division->id]);
    NewsArticle::factory()->create();

    $this->mock(BuildPublicSearchIndex::class)
        ->shouldNotReceive('handle');

    $assertNoSearchQueries = function (callable $request, bool $expectNoDomainQueries = true): void {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $response = $request();

        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        expect(strtolower($queries))
            ->not->toContain('entity_type');

        if ($expectNoDomainQueries) {
            expect(strtolower($queries))
                ->not->toContain('divisions')
                ->not->toContain('members')
                ->not->toContain('news_articles');
        }

        $response->assertInertia(fn (Assert $page) => $page->missing('publicSearch'));
    };

    $assertNoSearchQueries(fn () => $this->get(route('login'))->assertOk());

    $this->actingAs($user);

    $assertNoSearchQueries(fn () => $this->get(route('admin.dashboard'))->assertOk(), expectNoDomainQueries: false);
    $assertNoSearchQueries(fn () => $this->get(route('admin.divisions.index'))->assertOk(), expectNoDomainQueries: false);
    $assertNoSearchQueries(fn () => $this->get(route('admin.members.index'))->assertOk(), expectNoDomainQueries: false);
    $assertNoSearchQueries(fn () => $this->get(route('admin.news.index'))->assertOk(), expectNoDomainQueries: false);
    $assertNoSearchQueries(fn () => $this->get(route('profile.edit'))->assertOk());
});

test('search index builder executes a single query regardless of dataset size', function () {
    $measureBuilder = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        app(BuildPublicSearchIndex::class)->handle();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return count($queries);
    };

    $division = Division::factory()->create();
    Member::factory()->count(2)->create(['division_id' => $division->id]);
    NewsArticle::factory()->count(2)->create();

    $smallQueries = $measureBuilder();

    Division::factory()->count(5)->create();
    Member::factory()->count(20)->create(['division_id' => $division->id]);
    NewsArticle::factory()->count(15)->create();

    $largeQueries = $measureBuilder();

    expect($smallQueries)->toBe(1)
        ->and($largeQueries)->toBe(1);
});

test('division search links target the division page that renders the anchor section', function () {
    $divisions = collect(range(1, 7))->map(
        fn (int $sortOrder): Division => Division::factory()->create([
            'name' => sprintf('Divisi Halaman %d', $sortOrder),
            'sort_order' => $sortOrder,
        ]),
    );

    $index = app(BuildPublicSearchIndex::class)->handle();

    expect($index['divisions'][0]['url'])
        ->toBe('/divisi#divisi-'.$divisions[0]->id)
        ->and($index['divisions'][5]['url'])
        ->toBe('/divisi#divisi-'.$divisions[5]->id)
        ->and($index['divisions'][6]['url'])
        ->toBe('/divisi?page=2#divisi-'.$divisions[6]->id);
});

test('navbar search, full-text matching helper, result rendering, and division anchors keep required contracts', function () {
    $navbar = file_get_contents(resource_path('js/components/public-navbar.tsx'));
    $results = file_get_contents(resource_path('js/components/public-search-results.tsx'));
    $helper = file_get_contents(resource_path('js/lib/public-search.ts'));
    $divisionsPage = file_get_contents(resource_path('js/pages/divisions.tsx'));

    expect($helper)
        ->toContain('divisions: 3')
        ->toContain('members: 4')
        ->toContain('news: 3')
        ->toContain('query.trim().toLowerCase()')
        ->toContain('member.search_text.toLowerCase().includes(normalizedQuery)')
        ->toContain("normalizedQuery === 'male' && member.gender_label === 'Ikhwan'")
        ->toContain("normalizedQuery === 'female' && member.gender_label === 'Akhwat'")
        ->toContain('article.search_text.toLowerCase().includes(normalizedQuery)')
        ->toContain('Tidak ditemukan hasil untuk');

    expect($results)
        ->toContain('Tidak ditemukan hasil untuk')
        ->toContain('Divisi')
        ->toContain('Anggota')
        ->toContain('Berita')
        ->toContain('<ul')
        ->toContain('aria-labelledby=')
        ->not->toContain('search_text');

    expect($navbar)
        ->toContain('filterPublicSearchIndex')
        ->toContain('formatSearchAnnouncement')
        ->toContain('aria-live="polite"')
        ->toContain('aria-label="Cari anggota, divisi, atau berita"')
        ->toContain('aria-label="Buka pencarian"')
        ->toContain('aria-label="Tutup pencarian"')
        ->toContain('id="public-mobile-search-dialog"')
        ->toContain('mobileSearchTriggerRef.current.focus()')
        ->toContain("event.key !== 'Escape'");

    expect($divisionsPage)
        ->toContain('id={`divisi-${division.id}`}')
        ->toContain('scroll-mt-24');
});
