<?php

use App\Actions\Homepage\ActivateMediaSlot;
use App\Actions\Media\ResolveImageUrl;
use App\Enums\HomepagePosition;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('home route renders the beranda inertia page with the documented props', function () {
    expect(route('home'))->toBe(url('/'));

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->has('media.hero')
            ->has('media.banner')
            ->has('statistics')
            ->has('pillars')
            ->has('divisions')
            ->has('featuredMembers')
            ->has('latestNews')
            ->has('latestGallery'),
        );
});

test('home page resolves the active hero and banner media slots', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/homepage/hero.jpg', 'hero-image-bytes');
    Storage::disk('public')->put('osis/homepage/banner.jpg', 'banner-image-bytes');

    $hero = HomepageMedia::factory()->hero()->create([
        'title' => 'Foto Hero Beranda',
        'image_path' => 'osis/homepage/hero.jpg',
    ]);
    $banner = HomepageMedia::factory()->banner()->create([
        'title' => 'Foto Banner Pengenalan',
        'image_path' => 'osis/homepage/banner.jpg',
    ]);

    $activate = app(ActivateMediaSlot::class);
    $activate->handle(HomepagePosition::Hero, $hero);
    $activate->handle(HomepagePosition::Banner, $banner);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('media.hero.title', 'Foto Hero Beranda')
            ->where('media.hero.image_url', Storage::disk('public')->url('osis/homepage/hero.jpg'))
            ->where('media.hero.is_placeholder', false)
            ->where('media.banner.title', 'Foto Banner Pengenalan')
            ->where('media.banner.image_url', Storage::disk('public')->url('osis/homepage/banner.jpg'))
            ->where('media.banner.is_placeholder', false),
        );
});

test('home page falls back to the local placeholder when slots are empty or media files are missing', function () {
    Storage::fake('public');

    $placeholder = app(ResolveImageUrl::class)->placeholderUrl();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('media.hero.image_url', $placeholder)
            ->where('media.hero.is_placeholder', true)
            ->where('media.banner.image_url', $placeholder)
            ->where('media.banner.is_placeholder', true),
        );

    $media = HomepageMedia::factory()->hero()->create([
        'image_path' => 'osis/homepage/missing.jpg',
    ]);
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $media);

    $response = $this->get(route('home'))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('media.hero.image_url', $placeholder)
        ->where('media.hero.is_placeholder', true),
    );

    expect($response->getContent())
        ->not->toContain('osis/homepage/missing.jpg');
});

test('home page statistics reflect actual database counts', function () {
    $firstDivision = Division::factory()->create(['sort_order' => 1]);
    $secondDivision = Division::factory()->create(['sort_order' => 2]);

    Member::factory()->count(2)->create(['division_id' => $firstDivision->id]);
    Member::factory()->count(3)->create(['division_id' => $secondDivision->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('statistics.members', 5)
            ->where('statistics.divisions', 2)
            ->has('statistics', fn (Assert $statistics) => $statistics
                ->hasAll(['members', 'divisions'])
                ->etc(),
            ),
        );
});

test('home page returns pillars in sort order with stable id tie-breakers', function () {
    $third = Pillar::factory()->create(['title' => 'Pilar Ketiga', 'sort_order' => 3]);
    $first = Pillar::factory()->create(['title' => 'Pilar Pertama', 'sort_order' => 1]);
    $second = Pillar::factory()->create(['title' => 'Pilar Kedua', 'sort_order' => 2]);
    $firstTieBreaker = Pillar::factory()->create(['title' => 'Pilar Pertama B', 'sort_order' => 1]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('pillars', 4)
            ->where('pillars.0.id', $first->id)
            ->where('pillars.1.id', $firstTieBreaker->id)
            ->where('pillars.2.id', $second->id)
            ->where('pillars.3.id', $third->id)
            ->where('pillars.0.title', 'Pilar Pertama')
            ->has('pillars.0', fn (Assert $pillar) => $pillar
                ->hasAll(['id', 'title', 'description', 'avatar_url'])
                ->etc(),
            ),
        );
});

test('home page returns divisions in approved order with database-side member counts', function () {
    $lastDivision = Division::factory()->create([
        'name' => 'Divisi Humas',
        'sort_order' => 3,
    ]);
    $firstDivision = Division::factory()->create([
        'name' => 'Badan Pengurus Harian',
        'sort_order' => 1,
    ]);
    $secondDivision = Division::factory()->create([
        'name' => 'Divisi Keagamaan',
        'sort_order' => 2,
    ]);

    Member::factory()->count(2)->create(['division_id' => $firstDivision->id]);
    Member::factory()->count(1)->create(['division_id' => $secondDivision->id]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('divisions', 3)
            ->where('divisions.0.id', $firstDivision->id)
            ->where('divisions.0.name', 'Badan Pengurus Harian')
            ->where('divisions.0.members_count', 2)
            ->where('divisions.1.id', $secondDivision->id)
            ->where('divisions.1.members_count', 1)
            ->where('divisions.2.id', $lastDivision->id)
            ->where('divisions.2.members_count', 0)
            ->has('divisions.0', fn (Assert $division) => $division
                ->hasAll(['id', 'name', 'sort_order', 'members_count'])
                ->etc(),
            ),
        );
});

test('home page selects the four featured members in prototype order', function () {
    $division = Division::factory()->create(['name' => 'Divisi Keagamaan']);

    $members = Member::factory()
        ->count(6)
        ->sequence(fn ($sequence) => [
            'division_id' => $division->id,
            'name' => 'Anggota '.($sequence->index + 1),
        ])
        ->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('featuredMembers', 4)
            ->where('featuredMembers.0.id', $members[0]->id)
            ->where('featuredMembers.1.id', $members[1]->id)
            ->where('featuredMembers.2.id', $members[2]->id)
            ->where('featuredMembers.3.id', $members[3]->id)
            ->where('featuredMembers.0.name', 'Anggota 1')
            ->where('featuredMembers.0.division_name', 'Divisi Keagamaan')
            ->where('featuredMembers.0.gender_label', $members[0]->gender->label())
            ->has('featuredMembers.0', fn (Assert $member) => $member
                ->hasAll([
                    'id',
                    'name',
                    'gender',
                    'gender_label',
                    'photo_url',
                    'division_name',
                ])
                ->etc(),
            ),
        );
});

test('home page returns the latest three news articles newest first', function () {
    $baseDate = CarbonImmutable::parse('2026-02-01');

    foreach (range(0, 4) as $offset) {
        NewsArticle::factory()->create([
            'title' => 'Berita '.$offset,
            'content' => "Baris pertama berita {$offset}.\n\nBaris kedua berita {$offset}.",
            'published_date' => $baseDate->addDays($offset)->toDateString(),
        ]);
    }

    $newestTieBreaker = NewsArticle::factory()->create([
        'title' => 'Berita Terbaru Kedua',
        'published_date' => $baseDate->addDays(4)->toDateString(),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('latestNews', 3)
            ->where('latestNews.0.id', $newestTieBreaker->id)
            ->where('latestNews.0.title', 'Berita Terbaru Kedua')
            ->where('latestNews.1.title', 'Berita 4')
            ->where('latestNews.2.title', 'Berita 3')
            ->where('latestNews.0.published_date', '2026-02-05')
            ->where('latestNews.0.published_date_label', '5 Februari 2026')
            ->where('latestNews.1.excerpt', 'Baris pertama berita 4. Baris kedua berita 4.')
            ->has('latestNews.0', fn (Assert $article) => $article
                ->hasAll([
                    'id',
                    'title',
                    'slug',
                    'excerpt',
                    'published_date',
                    'published_date_label',
                    'image_url',
                ])
                ->etc(),
            ),
        );
});

test('home page returns the latest four gallery items newest first', function () {
    $baseDate = CarbonImmutable::parse('2026-02-01');

    $items = collect(range(0, 4))->map(function (int $offset) use ($baseDate): GalleryItem {
        $item = GalleryItem::factory()->create(['title' => 'Galeri '.$offset]);
        $item->forceFill([
            'created_at' => $baseDate->addDays($offset),
            'updated_at' => $baseDate->addDays($offset),
        ])->saveQuietly();

        return $item;
    });

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('latestGallery', 4)
            ->where('latestGallery.0.id', $items[4]->id)
            ->where('latestGallery.0.title', 'Galeri 4')
            ->where('latestGallery.1.title', 'Galeri 3')
            ->where('latestGallery.2.title', 'Galeri 2')
            ->where('latestGallery.3.title', 'Galeri 1')
            ->has('latestGallery.0', fn (Assert $item) => $item
                ->hasAll(['id', 'title', 'description', 'image_url'])
                ->etc(),
            ),
        );
});

test('home page renders without domain data and exposes empty collections', function () {
    $placeholder = app(ResolveImageUrl::class)->placeholderUrl();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('home')
            ->where('statistics.members', 0)
            ->where('statistics.divisions', 0)
            ->has('pillars', 0)
            ->has('divisions', 0)
            ->has('featuredMembers', 0)
            ->has('latestNews', 0)
            ->has('latestGallery', 0)
            ->where('media.hero.image_url', $placeholder)
            ->where('media.banner.image_url', $placeholder),
        );
});

test('home page ships Indonesian empty states for every list section', function () {
    $page = file_get_contents(resource_path('js/pages/home.tsx'));

    expect($page)
        ->toContain('Pilar organisasi belum ditambahkan.')
        ->toContain('Data divisi belum tersedia.')
        ->toContain('Profil pengurus belum tersedia.')
        ->toContain('Belum ada berita yang dipublikasikan.')
        ->toContain('Belum ada dokumentasi galeri.')
        ->toContain('Pengurus OSIS SMP Baitul Quran Yogyakarta')
        ->toContain('/berita/${article.slug}');
});

test('home page does not expose finance transactions or administrator information', function () {
    FinanceTransaction::factory()->create([
        'description' => 'Rahasia transaksi kas OSIS',
        'amount' => 987654321,
    ]);

    $administrator = User::factory()->create([
        'name' => 'Administrator Rahasia',
        'username' => 'admin.rahasia',
        'email' => 'admin.rahasia@example.test',
    ]);

    $response = $this->get(route('home'))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->missing('finance')
        ->missing('financeTransactions')
        ->where('auth.user', null)
        ->etc(),
    );

    expect($response->getContent())
        ->not->toContain('Rahasia transaksi kas OSIS')
        ->not->toContain('987654321')
        ->not->toContain('admin.rahasia')
        ->not->toContain($administrator->email);
});

test('home page query count stays bounded as domain data grows', function () {
    Storage::fake('public');

    $hero = HomepageMedia::factory()->hero()->create();
    $banner = HomepageMedia::factory()->banner()->create();
    $activate = app(ActivateMediaSlot::class);
    $activate->handle(HomepagePosition::Hero, $hero);
    $activate->handle(HomepagePosition::Banner, $banner);

    $seedData = function (int $divisions, int $membersPerDivision, int $extras): void {
        Division::factory()->count($divisions)->create()->each(
            function (Division $division) use ($membersPerDivision): void {
                Member::factory()->count($membersPerDivision)->create([
                    'division_id' => $division->id,
                ]);
            },
        );

        Pillar::factory()->count($extras)->create();
        NewsArticle::factory()->count($extras)->create();
        GalleryItem::factory()->count($extras)->create();
    };

    $measure = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get(route('home'))->assertOk();

        $count = DB::getQueryLog();
        DB::disableQueryLog();

        return count($count);
    };

    $seedData(2, 2, 3);
    $smallDatasetQueries = $measure();

    $seedData(8, 6, 12);
    $largeDatasetQueries = $measure();

    expect($largeDatasetQueries)->toBe($smallDatasetQueries)
        ->and($largeDatasetQueries)->toBeLessThanOrEqual(15);
});
