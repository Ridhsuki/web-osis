<?php

use App\Enums\Gender;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('authenticated administrators see the database-backed dashboard', function () {
    $user = User::factory()->withoutEmail()->create();
    $division = Division::factory()->create(['name' => 'Divisi Media']);

    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Aisyah Rahma',
        'gender' => Gender::Female,
    ]);
    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Fathan Hakim',
        'gender' => Gender::Male,
    ]);
    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Nadia Putri',
        'gender' => Gender::Female,
    ]);

    NewsArticle::factory()->count(2)->create();
    GalleryItem::factory()->count(3)->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('statistics.divisions', 1)
            ->where('statistics.members.total', 3)
            ->where('statistics.members.ikhwan', 1)
            ->where('statistics.members.akhwat', 2)
            ->where('statistics.news', 2)
            ->where('statistics.gallery', 3),
        );
});

test('dashboard counts are zero and latest content is empty without records', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->where('statistics.divisions', 0)
            ->where('statistics.members.total', 0)
            ->where('statistics.members.ikhwan', 0)
            ->where('statistics.members.akhwat', 0)
            ->where('statistics.news', 0)
            ->where('statistics.gallery', 0)
            ->where('latestNews', [])
            ->where('latestMembers', [])
            ->where('latestGallery', []),
        );
});

test('latest dashboard content is ordered newest first and limited to five records', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'Divisi Kajian']);

    foreach (range(1, 7) as $dayOffset) {
        $createdAt = Carbon::now()->subDays($dayOffset);

        NewsArticle::factory()->create([
            'title' => sprintf('Berita Hari %d', $dayOffset),
            'published_date' => $createdAt,
            'created_at' => $createdAt,
        ]);

        Member::factory()->create([
            'division_id' => $division->id,
            'name' => sprintf('Anggota Hari %d', $dayOffset),
            'created_at' => $createdAt,
        ]);

        GalleryItem::factory()->create([
            'title' => sprintf('Galeri Hari %d', $dayOffset),
            'created_at' => $createdAt,
        ]);
    }

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('latestNews', 5)
            ->has('latestMembers', 5)
            ->has('latestGallery', 5)
            ->where('latestNews.0.title', 'Berita Hari 1')
            ->where('latestMembers.0.name', 'Anggota Hari 1')
            ->where('latestGallery.0.title', 'Galeri Hari 1'),
        );
});

test('latest dashboard payload exposes presentation fields and public media urls only', function () {
    $user = User::factory()->create();
    $division = Division::factory()->create(['name' => 'Divisi Humas']);

    Storage::fake('public');
    Storage::disk('public')->put('osis/members/foto-anggota.jpg', 'fake-image');
    Storage::disk('public')->put('osis/news/sampul-berita.jpg', 'fake-image');
    Storage::disk('public')->put('osis/gallery/foto-kegiatan.jpg', 'fake-image');

    $memberPhotoUrl = Storage::disk('public')->url('osis/members/foto-anggota.jpg');
    $newsImageUrl = Storage::disk('public')->url('osis/news/sampul-berita.jpg');
    $galleryImageUrl = Storage::disk('public')->url('osis/gallery/foto-kegiatan.jpg');

    Member::factory()->create([
        'division_id' => $division->id,
        'name' => 'Siti Aminah',
        'photo_path' => 'osis/members/foto-anggota.jpg',
    ]);

    NewsArticle::factory()->create([
        'title' => 'Kegiatan Bakti Sosial',
        'slug' => 'kegiatan-bakti-sosial',
        'content' => str_repeat('Isi berita internal yang panjang. ', 20),
        'image_path' => 'osis/news/sampul-berita.jpg',
        'published_date' => '2026-11-20',
    ]);

    GalleryItem::factory()->create([
        'title' => 'Foto Kegiatan',
        'image_path' => 'osis/gallery/foto-kegiatan.jpg',
        'description' => 'Deskripsi internal galeri.',
    ]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->has('latestNews.0', fn (Assert $article) => $article
                ->where('title', 'Kegiatan Bakti Sosial')
                ->where('slug', 'kegiatan-bakti-sosial')
                ->where('image_url', $newsImageUrl)
                ->where('url', '/berita/kegiatan-bakti-sosial')
                ->missing('image_path')
                ->missing('content')
                ->etc(),
            )
            ->has('latestMembers.0', fn (Assert $member) => $member
                ->where('name', 'Siti Aminah')
                ->where('division_name', 'Divisi Humas')
                ->where('photo_url', $memberPhotoUrl)
                ->missing('photo_path')
                ->missing('vision_mission')
                ->missing('division_id')
                ->etc(),
            )
            ->has('latestGallery.0', fn (Assert $item) => $item
                ->where('title', 'Foto Kegiatan')
                ->where('image_url', $galleryImageUrl)
                ->missing('image_path')
                ->missing('description')
                ->etc(),
            ),
        );
});

test('guests are redirected to login before the dashboard queries run', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('dashboard executes a bounded number of queries without n plus one or finance leakage', function () {
    $user = User::factory()->create();
    $divisions = Division::factory()->count(3)->create();

    foreach ($divisions as $division) {
        Member::factory()->count(4)->create([
            'division_id' => $division->id,
        ]);
    }

    NewsArticle::factory()->count(6)->create();
    GalleryItem::factory()->count(6)->create();

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/dashboard')
            ->missing('finance'),
        );

    expect(count($queries))->toBeLessThanOrEqual(8);
});

test('dashboard summary cards link to registered admin resource routes', function () {
    $dashboardSource = file_get_contents(resource_path('js/pages/admin/dashboard.tsx'));

    expect($dashboardSource)->not->toBeFalse()
        ->and($dashboardSource)->toContain("from '@/routes/admin/divisions'")
        ->and($dashboardSource)->toContain("from '@/routes/admin/members'")
        ->and($dashboardSource)->toContain("from '@/routes/admin/news'")
        ->and($dashboardSource)->toContain("from '@/routes/admin/gallery'")
        ->and($dashboardSource)->toContain('divisionsIndex.url()')
        ->and($dashboardSource)->toContain('membersIndex.url()')
        ->and($dashboardSource)->toContain('newsIndex.url()')
        ->and($dashboardSource)->toContain('galleryIndex.url()');
});
