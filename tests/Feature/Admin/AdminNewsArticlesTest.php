<?php

use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot access any admin news endpoint', function () {
    $article = NewsArticle::factory()->create([
        'title' => 'Berita Terlindungi',
        'slug' => 'berita-terlindungi',
        'published_date' => '2026-04-01',
        'content' => 'Konten terlindungi.',
    ]);

    $this->get(route('admin.news.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.news.store'), [
        'title' => 'Berita Baru Tamu',
        'published_date' => '2026-04-02',
        'content' => 'Konten baru tamu.',
    ])->assertRedirect(route('login'));

    $this->put(route('admin.news.update', $article), [
        'title' => 'Berita Diubah Put',
        'published_date' => '2026-04-03',
        'content' => 'Konten diubah put.',
    ])->assertRedirect(route('login'));

    $this->patch(route('admin.news.update', $article), [
        'title' => 'Berita Diubah Patch',
        'published_date' => '2026-04-03',
        'content' => 'Konten diubah patch.',
    ])->assertRedirect(route('login'));

    $this->delete(route('admin.news.destroy', $article))
        ->assertRedirect(route('login'));

    expect(NewsArticle::query()->count())->toBe(1)
        ->and($article->fresh()?->title)->toBe('Berita Terlindungi');
});

test('authenticated administrators can view news index ordered newest first with image urls and no image_path leakage', function () {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();
    $storedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('cover.jpg', 800, 450),
        MediaDirectory::News,
    );

    $olderArticle = NewsArticle::factory()->withoutImage()->create([
        'title' => 'Berita Lama',
        'slug' => 'berita-lama',
        'published_date' => '2026-03-01',
        'content' => 'Isi berita lama.',
    ]);

    $newerArticle = NewsArticle::factory()->create([
        'title' => 'Berita Terbaru',
        'slug' => 'berita-terbaru',
        'published_date' => '2026-03-10',
        'image_path' => $storedPath,
        'content' => "Paragraf pertama.\n\nParagraf kedua.",
    ]);

    $placeholderUrl = app(ResolveImageUrl::class)->placeholderUrl();

    $response = $this->actingAs($user)
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/news/index')
            ->has('articles', 2)
            ->has('articles.0', fn (Assert $item) => $item
                ->where('id', $newerArticle->id)
                ->where('title', 'Berita Terbaru')
                ->where('slug', 'berita-terbaru')
                ->where('published_date', '2026-03-10')
                ->where('image_url', Storage::disk('public')->url($storedPath))
                ->where('has_image', true)
                ->where('public_url', '/berita/berita-terbaru')
                ->missing('image_path')
                ->etc(),
            )
            ->has('articles.1', fn (Assert $item) => $item
                ->where('id', $olderArticle->id)
                ->where('image_url', $placeholderUrl)
                ->where('has_image', false)
                ->missing('image_path')
                ->etc(),
            ),
        );

    expect($response->getContent())->not->toContain('image_path');
});

test('authenticated administrators can create a news article without an image and ignore raw slug input', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => '  Kegiatan OSIS Bulan Desember  ',
            'slug' => 'slug-manual-yang-harus-diabaikan',
            'published_date' => '2026-12-05',
            'content' => "  Paragraf pembuka.\n\nParagraf penutup.  ",
        ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => 'Berita "Kegiatan OSIS Bulan Desember" berhasil ditambahkan.',
    ]);

    $article = NewsArticle::query()->first();

    expect($article)->not->toBeNull()
        ->and($article?->title)->toBe('Kegiatan OSIS Bulan Desember')
        ->and($article?->slug)->toBe('kegiatan-osis-bulan-desember')
        ->and($article?->published_date->toDateString())->toBe('2026-12-05')
        ->and($article?->content)->toBe("Paragraf pembuka.\n\nParagraf penutup.")
        ->and($article?->image_path)->toBeNull()
        ->and($article?->image_url)->toBe(app(ResolveImageUrl::class)->placeholderUrl());
});

test('creating articles with colliding titles generates unique suffixes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => 'Rapat Kerja OSIS',
            'published_date' => '2026-04-10',
            'content' => 'Rapat kerja pertama.',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => 'Rapat Kerja OSIS',
            'published_date' => '2026-04-11',
            'content' => 'Rapat kerja kedua.',
        ])
        ->assertSessionHasNoErrors();

    $slugs = NewsArticle::query()->orderBy('id')->pluck('slug')->all();

    expect($slugs)->toBe(['rapat-kerja-osis', 'rapat-kerja-osis-2']);
});

test('editing title, content, or published date without explicit regeneration keeps the original slug stable', function () {
    $user = User::factory()->create();

    $article = NewsArticle::factory()->create([
        'title' => 'Kegiatan OSIS Bulan Desember',
        'slug' => 'kegiatan-osis-bulan-desember',
        'published_date' => '2026-12-01',
        'content' => 'Konten awal artikel.',
    ]);

    $this->actingAs($user)
        ->put(route('admin.news.update', $article), [
            'title' => 'Kegiatan OSIS dan Program Sekolah',
            'published_date' => '2026-12-02',
            'content' => 'Konten diperbarui tanpa regenerasi.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();

    expect($article->title)->toBe('Kegiatan OSIS dan Program Sekolah')
        ->and($article->slug)->toBe('kegiatan-osis-bulan-desember')
        ->and($article->published_date->toDateString())->toBe('2026-12-02')
        ->and($article->content)->toBe('Konten diperbarui tanpa regenerasi.')
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Berita "Kegiatan OSIS dan Program Sekolah" berhasil diperbarui.',
        ]);

    $this->actingAs($user)
        ->patch(route('admin.news.update', $article), [
            'title' => 'Judul Baru Dengan Flag False',
            'published_date' => '2026-12-03',
            'content' => 'Konten diperbarui dengan flag false.',
            'regenerate_slug' => false,
        ])
        ->assertSessionHasNoErrors();

    expect($article->refresh()->slug)->toBe('kegiatan-osis-bulan-desember');

    $this->get(route('news.show', 'kegiatan-osis-bulan-desember'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/show')
            ->where('article.id', $article->id)
            ->where('article.title', 'Judul Baru Dengan Flag False')
            ->where('article.content', 'Konten diperbarui dengan flag false.')
            ->where('article.published_date', '2026-12-03'),
        );
});

test('explicit slug regeneration updates slug from the new title, ignores current article id, and resolves collisions', function () {
    $user = User::factory()->create();

    $existingTarget = NewsArticle::factory()->create([
        'title' => 'Program Unggulan Sekolah',
        'slug' => 'program-unggulan-sekolah',
        'published_date' => '2026-05-01',
    ]);

    $article = NewsArticle::factory()->create([
        'title' => 'Kegiatan Lama OSIS',
        'slug' => 'kegiatan-lama-osis',
        'published_date' => '2026-05-02',
    ]);

    // Regenerating with colliding title produces unique -2 suffix.
    $this->actingAs($user)
        ->patch(route('admin.news.update', $article), [
            'title' => 'Program Unggulan Sekolah',
            'published_date' => '2026-05-03',
            'content' => 'Konten setelah regenerasi slug.',
            'regenerate_slug' => true,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();

    expect($article->slug)->toBe('program-unggulan-sekolah-2');

    // Old slug returns 404; new slug resolves on public detail page with updated data.
    $this->get('/berita/kegiatan-lama-osis')->assertNotFound();
    $this->get(route('news.show', $article))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('article.id', $article->id)
            ->where('article.slug', 'program-unggulan-sekolah-2')
            ->where('article.title', 'Program Unggulan Sekolah')
            ->where('article.content', 'Konten setelah regenerasi slug.'),
        );

    // Regenerating existingTarget with its own title ignores its own ID and keeps its slug.
    $this->actingAs($user)
        ->patch(route('admin.news.update', $existingTarget), [
            'title' => 'Program Unggulan Sekolah',
            'published_date' => '2026-05-04',
            'content' => 'Konten tetap pada slug utama.',
            'regenerate_slug' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($existingTarget->refresh()->slug)->toBe('program-unggulan-sekolah');
});

test('public news index, dashboard latest news, and public search reflect admin CRUD changes immediately', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => 'Lomba Pidato Bahasa Arab',
            'published_date' => '2026-06-15',
            'content' => 'Dokumentasi lomba pidato pelajar SMP Baitul Quran.',
            'image_path' => UploadedFile::fake()->image('pidato.jpg', 800, 450),
        ])
        ->assertSessionHasNoErrors();

    $article = NewsArticle::query()->firstOrFail();

    $this->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.0.title', 'Lomba Pidato Bahasa Arab')
            ->where('articles.0.slug', 'lomba-pidato-bahasa-arab')
            ->where('articles.0.image_url', Storage::disk('public')->url((string) $article->image_path)),
        );

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('statistics.news', 1)
            ->where('latestNews.0.title', 'Lomba Pidato Bahasa Arab')
            ->where('latestNews.0.url', '/berita/lomba-pidato-bahasa-arab'),
        );

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('publicSearch.news.0.title', 'Lomba Pidato Bahasa Arab')
            ->where('publicSearch.news.0.url', '/berita/lomba-pidato-bahasa-arab'),
        );
});

test('updating publication date reorders articles on both admin and public news listings and preserves slug binding', function () {
    $user = User::factory()->create();

    $older = NewsArticle::factory()->create([
        'title' => 'Berita Awal',
        'slug' => 'berita-awal',
        'published_date' => '2026-06-01',
        'content' => 'Konten awal.',
    ]);

    NewsArticle::factory()->create([
        'title' => 'Berita Pertengahan',
        'slug' => 'berita-pertengahan',
        'published_date' => '2026-06-10',
        'content' => 'Konten pertengahan.',
    ]);

    $this->actingAs($user)
        ->patch('/admin/berita/BERITA-AWAL', [
            'title' => 'Berita Awal Dipindahkan Ke Atas',
            'published_date' => '2026-06-20',
            'content' => 'Konten dipindahkan ke tanggal terbaru.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $this->actingAs($user)
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.0.id', $older->id)
            ->where('articles.0.slug', 'berita-awal'),
        );

    $this->get(route('news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('articles.0.id', $older->id)
            ->where('articles.0.slug', 'berita-awal'),
        );
});

test('authenticated administrators can upload valid jpg, jpeg, png, and webp cover images up to 5 MB', function (string $filename, string $expectedExtension, int $kilobytes) {
    Storage::fake('public');

    $user = User::factory()->create();
    $file = UploadedFile::fake()->image($filename, 800, 450)->size($kilobytes);

    $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => 'Publikasi Dengan Gambar',
            'published_date' => '2026-07-01',
            'content' => 'Isi berita bergambar.',
            'image_path' => $file,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article = NewsArticle::query()->first();

    expect($article)->not->toBeNull()
        ->and($article?->image_path)->toMatch('/^osis\/news\/[0-9a-f-]{36}\.'.$expectedExtension.'$/')
        ->and($article?->image_path)->not->toContain(pathinfo($filename, PATHINFO_FILENAME))
        ->and(Storage::disk('public')->exists((string) $article?->image_path))->toBeTrue()
        ->and($article?->image_url)->toBe(Storage::disk('public')->url((string) $article?->image_path));
})->with([
    'jpg cover' => ['sampul.jpg', 'jpg', 200],
    'jpeg cover' => ['sampul.jpeg', 'jpg', 200],
    'png cover' => ['sampul.png', 'png', 200],
    'webp cover' => ['sampul.webp', 'webp', 200],
    'exact 5 MB cover' => ['max-boundary.jpg', 'jpg', 5120],
]);

test('updating a news article without a new image preserves the existing cover image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $originalPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('existing.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Judul Awal',
        'slug' => 'judul-awal',
        'published_date' => '2026-07-10',
        'content' => 'Isi awal.',
        'image_path' => $originalPath,
    ]);

    $this->actingAs($user)
        ->put(route('admin.news.update', $article), [
            'title' => 'Judul Diperbarui',
            'published_date' => '2026-07-11',
            'content' => 'Isi diperbarui.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();

    expect($article->image_path)->toBe($originalPath)
        ->and(Storage::disk('public')->exists($originalPath))->toBeTrue();
});

test('replacing a news cover image deletes the previous file after commit', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('old-cover.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Ganti Gambar',
        'slug' => 'berita-ganti-gambar',
        'published_date' => '2026-07-15',
        'content' => 'Konten berita.',
        'image_path' => $oldPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.news.update', $article), [
            '_method' => 'PUT',
            'title' => 'Berita Ganti Gambar',
            'published_date' => '2026-07-15',
            'content' => 'Konten berita terbarui.',
            'image_path' => UploadedFile::fake()->image('new-cover.png', 800, 450),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article->refresh();

    expect($article->image_path)->not->toBe($oldPath)
        ->and($article->image_path)->toStartWith('osis/news/')
        ->and($article->image_path)->toEndWith('.png')
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->exists((string) $article->image_path))->toBeTrue();
});

test('an ordinary POST to the news update URL is rejected without method spoofing', function () {
    $user = User::factory()->create();

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Tanpa Spoofing',
        'slug' => 'berita-tanpa-spoofing',
        'published_date' => '2026-07-16',
        'content' => 'Konten awal.',
    ]);

    $this->actingAs($user)
        ->post(route('admin.news.update', $article), [
            'title' => 'Berita Diubah Tanpa Spoofing',
            'published_date' => '2026-07-17',
            'content' => 'Konten diubah tanpa spoofing.',
        ])
        ->assertMethodNotAllowed();

    $article->refresh();

    expect($article->title)->toBe('Berita Tanpa Spoofing')
        ->and($article->content)->toBe('Konten awal.');
});

test('after-commit cleanup failure does not delete the committed replacement image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('old-cover.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Bersih',
        'slug' => 'berita-bersih',
        'published_date' => '2026-07-18',
        'content' => 'Konten bersih.',
        'image_path' => $oldPath,
    ]);

    $this->app->instance(DeleteImage::class, new class($oldPath) extends DeleteImage
    {
        public function __construct(private readonly string $failingPath) {}

        public function handle(?string $path): bool
        {
            if ($path === $this->failingPath) {
                throw new RuntimeException('Simulated after-commit cleanup failure');
            }

            return parent::handle($path);
        }
    });

    try {
        $this->withoutExceptionHandling()
            ->actingAs($user)
            ->post(route('admin.news.update', $article), [
                '_method' => 'PUT',
                'title' => 'Berita Bersih Diperbarui',
                'published_date' => '2026-07-19',
                'content' => 'Konten bersih diperbarui.',
                'image_path' => UploadedFile::fake()->image('new-cover.png', 800, 450),
            ]);
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated after-commit cleanup failure');
    }

    $article->refresh();

    expect($article->title)->toBe('Berita Bersih Diperbarui')
        ->and($article->image_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists((string) $article->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeTrue();
});

test('failed validation on news image upload rejects invalid files without deleting existing image or creating orphans', function (mixed $invalidFile) {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('existing.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Stabil',
        'slug' => 'berita-stabil',
        'published_date' => '2026-07-20',
        'content' => 'Konten stabil.',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->from(route('admin.news.index'))
        ->post(route('admin.news.store'), [
            'title' => 'Berita Gagal',
            'published_date' => '2026-07-21',
            'content' => 'Konten gagal.',
            'image_path' => $invalidFile,
        ])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors('image_path');

    $this->actingAs($user)
        ->from(route('admin.news.index'))
        ->post(route('admin.news.update', $article), [
            '_method' => 'PUT',
            'title' => 'Berita Stabil',
            'published_date' => '2026-07-20',
            'content' => 'Konten stabil.',
            'image_path' => $invalidFile,
        ])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors('image_path');

    expect($article->fresh()?->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->allFiles('osis/news'))->toBe([$existingPath]);
})->with([
    'svg upload' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'cover.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'spoofed svg with jpg extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'spoofed.jpg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>',
    ),
    'invalid mime text disguised as png' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'fake.png',
        'plain text bytes',
    ),
    'gif upload' => fn (): UploadedFile => UploadedFile::fake()->image('animated.gif', 100, 100),
    'pdf upload' => fn (): UploadedFile => UploadedFile::fake()->create('document.pdf', 50, 'application/pdf'),
    'oversized 5121 KB upload' => fn (): UploadedFile => UploadedFile::fake()->image('too-big.jpg', 100, 100)->size(5121),
    'external url string' => 'https://example.com/cover.jpg',
    'base64 data uri' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'manual internal path string' => 'osis/news/manual-path.jpg',
]);

test('failed database persistence during news create or image replacement cleans up the new file and preserves the old file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('existing.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Aman',
        'slug' => 'berita-aman',
        'published_date' => '2026-08-01',
        'content' => 'Konten aman.',
        'image_path' => $existingPath,
    ]);

    NewsArticle::saving(static function (NewsArticle $savingArticle): void {
        if ($savingArticle->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated persistence failure');
        }
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.news.store'), [
                    'title' => 'Trigger Failure',
                    'published_date' => '2026-08-02',
                    'content' => 'Konten gagal.',
                    'image_path' => UploadedFile::fake()->image('orphan-create.jpg', 800, 450),
                ]);
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect(Storage::disk('public')->allFiles('osis/news'))->toBe([$existingPath]);

        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.news.update', $article), [
                    '_method' => 'PUT',
                    'title' => 'Trigger Failure',
                    'published_date' => '2026-08-02',
                    'content' => 'Konten gagal.',
                    'image_path' => UploadedFile::fake()->image('orphan-update.png', 800, 450),
                ]);
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect($article->fresh()?->image_path)->toBe($existingPath)
            ->and(Storage::disk('public')->allFiles('osis/news'))->toBe([$existingPath]);
    } finally {
        NewsArticle::flushEventListeners();
    }
});

test('deleting a news article removes its managed image after commit without deleting shared or other articles files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $deletedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('deleted-cover.jpg', 800, 450),
        MediaDirectory::News,
    );
    $otherPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('other-cover.jpg', 800, 450),
        MediaDirectory::News,
    );
    $sharedPath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('shared-cover.jpg', 800, 450),
        MediaDirectory::News,
    );

    $articleToDelete = NewsArticle::factory()->create([
        'title' => 'Berita Dihapus',
        'slug' => 'berita-dihapus',
        'image_path' => $deletedPath,
    ]);
    $otherArticle = NewsArticle::factory()->create([
        'title' => 'Berita Lain',
        'slug' => 'berita-lain',
        'image_path' => $otherPath,
    ]);
    $sharedOne = NewsArticle::factory()->create([
        'title' => 'Berita Shared 1',
        'slug' => 'berita-shared-1',
        'image_path' => $sharedPath,
    ]);
    $sharedTwo = NewsArticle::factory()->create([
        'title' => 'Berita Shared 2',
        'slug' => 'berita-shared-2',
        'image_path' => $sharedPath,
    ]);

    $this->actingAs($user)
        ->delete(route('admin.news.destroy', $articleToDelete))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    expect(NewsArticle::query()->whereKey($articleToDelete->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists($deletedPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($otherPath))->toBeTrue()
        ->and($otherArticle->fresh()?->image_path)->toBe($otherPath)
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Berita "Berita Dihapus" berhasil dihapus.',
        ]);

    $this->actingAs($user)
        ->delete(route('admin.news.destroy', $sharedOne))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    expect(NewsArticle::query()->whereKey($sharedOne->id)->exists())->toBeFalse()
        ->and(NewsArticle::query()->whereKey($sharedTwo->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeTrue();
});

test('failed database deletion does not delete the news cover image prematurely', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $imagePath = app(StoreImage::class)->handle(
        UploadedFile::fake()->image('protected.jpg', 800, 450),
        MediaDirectory::News,
    );

    $article = NewsArticle::factory()->create([
        'title' => 'Berita Dilindungi',
        'slug' => 'berita-dilindungi',
        'image_path' => $imagePath,
    ]);

    NewsArticle::deleting(static function (): void {
        throw new RuntimeException('Simulated delete failure');
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->delete(route('admin.news.destroy', $article));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect(NewsArticle::query()->whereKey($article->id)->exists())->toBeTrue()
            ->and(Storage::disk('public')->exists($imagePath))->toBeTrue();
    } finally {
        NewsArticle::flushEventListeners();
    }
});

test('news validation enforces required title, valid publication date, and safe content length limits', function (array $overrides, array $expectedErrorFields) {
    $user = User::factory()->create();
    $article = NewsArticle::factory()->create([
        'title' => 'Judul Tetap',
        'slug' => 'judul-tetap',
        'published_date' => '2026-09-01',
        'content' => 'Konten tetap.',
    ]);

    $basePayload = [
        'title' => 'Judul Valid',
        'published_date' => '2026-09-10',
        'content' => 'Isi berita yang valid.',
    ];

    $payload = array_merge($basePayload, $overrides);

    foreach ($overrides as $key => $value) {
        if ($value === '__UNSET__') {
            unset($payload[$key]);
        }
    }

    $this->actingAs($user)
        ->from(route('admin.news.index'))
        ->post(route('admin.news.store'), $payload)
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    $this->actingAs($user)
        ->from(route('admin.news.index'))
        ->put(route('admin.news.update', $article), $payload)
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect($article->fresh()?->title)->toBe('Judul Tetap');
})->with([
    'missing title' => [['title' => '__UNSET__'], ['title']],
    'blank title' => [['title' => '   '], ['title']],
    'title exceeds 255 chars' => [['title' => str_repeat('a', NewsArticle::MAX_TITLE_LENGTH + 1)], ['title']],
    'missing published_date' => [['published_date' => '__UNSET__'], ['published_date']],
    'blank published_date' => [['published_date' => '   '], ['published_date']],
    'invalid published_date string' => [['published_date' => 'bukan-tanggal'], ['published_date']],
    'invalid calendar date feb 30' => [['published_date' => '2026-02-30'], ['published_date']],
    'out of range year below 1000' => [['published_date' => '0999-12-31'], ['published_date']],
    'missing content' => [['content' => '__UNSET__'], ['content']],
    'blank content' => [['content' => '   '], ['content']],
    'content exceeds max length' => [['content' => str_repeat('c', NewsArticle::MAX_CONTENT_LENGTH + 1)], ['content']],
]);

test('news validation rejects invalid regenerate_slug values on update and accepts exact boundary lengths', function () {
    $user = User::factory()->create();

    $maxTitle = str_repeat('j', NewsArticle::MAX_TITLE_LENGTH);
    $maxContent = str_repeat('k', NewsArticle::MAX_CONTENT_LENGTH);

    $this->actingAs($user)
        ->post(route('admin.news.store'), [
            'title' => $maxTitle,
            'published_date' => '2026-09-15',
            'content' => $maxContent,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.news.index'));

    $article = NewsArticle::query()->firstOrFail();

    expect($article->title)->toBe($maxTitle)
        ->and($article->content)->toBe($maxContent)
        ->and(strlen($article->slug))->toBeLessThanOrEqual(191);

    $this->actingAs($user)
        ->from(route('admin.news.index'))
        ->patch(route('admin.news.update', $article), [
            'title' => 'Judul Baru',
            'published_date' => '2026-09-16',
            'content' => 'Konten baru.',
            'regenerate_slug' => 'invalid-boolean',
        ])
        ->assertRedirect(route('admin.news.index'))
        ->assertSessionHasErrors('regenerate_slug');
});

test('admin news index paginates 15 per page, redirects out-of-range pages, and executes bounded queries', function () {
    $user = User::factory()->create();

    NewsArticle::factory()->count(16)->create();

    $this->actingAs($user)
        ->get(route('admin.news.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('articles', 15)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.total', 16),
        );

    $this->actingAs($user)
        ->get(route('admin.news.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('articles', 1)
            ->where('pagination.current_page', 2),
        );

    $this->actingAs($user)
        ->get(route('admin.news.index', ['page' => 99]))
        ->assertRedirect(route('admin.news.index', ['page' => 2]));

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($user)->get(route('admin.news.index'))->assertOk();
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect(count($queries))->toBeLessThanOrEqual(5);
});
