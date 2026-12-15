<?php

use App\Actions\Homepage\ActivateMediaSlot;
use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\HomepageSlot;
use App\Models\User;
use Database\Seeders\HomepageSlotSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'seeding.demo' => false,
    ]);
});

/**
 * Build a valid homepage media payload, optionally overriding or unsetting fields.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function adminHomepageMediaPayload(array $overrides = []): array
{
    $payload = array_merge([
        'title' => 'Foto Utama Beranda OSIS',
        'position' => HomepagePosition::Hero->value,
    ], $overrides);

    foreach ($payload as $key => $value) {
        if ($value === '__UNSET__') {
            unset($payload[$key]);
        }
    }

    return $payload;
}

/**
 * Store a real managed image on the public disk for homepage media assertions.
 */
function storeAdminHomepageMediaTestImage(string $filename = 'beranda.jpg'): string
{
    return app(StoreImage::class)->handle(
        UploadedFile::fake()->image($filename, 320, 200),
        MediaDirectory::Homepage,
    );
}

/**
 * Create a gallery item with a real managed image stored on the public disk.
 *
 * @param  array<string, mixed>  $attributes
 */
function createAdminHomepageMediaGalleryItem(array $attributes = [], string $filename = 'galeri.jpg'): GalleryItem
{
    $path = app(StoreImage::class)->handle(
        UploadedFile::fake()->image($filename, 400, 300),
        MediaDirectory::Gallery,
    );

    return GalleryItem::factory()->create(array_merge([
        'image_path' => $path,
    ], $attributes));
}

test('guests cannot access any admin homepage media endpoint', function () {
    Storage::fake('public');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Terlindungi',
        'image_path' => 'osis/homepage/terlindungi.jpg',
    ]);

    $this->get(route('admin.homepage-media.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
        'image_path' => UploadedFile::fake()->image('tamu.jpg', 200, 200),
    ]))->assertRedirect(route('login'));

    $this->put(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
        'title' => 'Media Tamu Diubah',
    ]))->assertRedirect(route('login'));

    $this->patch(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
        'title' => 'Media Tamu Patch',
    ]))->assertRedirect(route('login'));

    $this->delete(route('admin.homepage-media.destroy', $media))
        ->assertRedirect(route('login'));

    $this->post(route('admin.homepage-media.activate', $media), [
        'slot' => HomepagePosition::Hero->value,
    ])->assertRedirect(route('login'));

    expect(HomepageMedia::query()->count())->toBe(1)
        ->and($media->fresh()?->title)->toBe('Media Terlindungi')
        ->and(HomepageSlot::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([]);
});

test('authenticated administrators can view slot previews, paginated library, and usable gallery picker without path leakage', function () {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();
    $this->seed(HomepageSlotSeeder::class);

    $heroPath = storeAdminHomepageMediaTestImage('hero.jpg');
    $bannerPath = storeAdminHomepageMediaTestImage('banner.jpg');

    $heroMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Utama Aktif',
        'image_path' => $heroPath,
        'created_at' => Carbon::now()->subDays(2),
    ]);
    $bannerMedia = HomepageMedia::factory()->banner()->create([
        'title' => 'Banner Pengenalan Aktif',
        'image_path' => $bannerPath,
        'created_at' => Carbon::now()->subDay(),
    ]);

    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $heroMedia);
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Banner, $bannerMedia);

    $usableGallery = createAdminHomepageMediaGalleryItem(['title' => 'Dokumentasi Layak']);
    $missingGallery = GalleryItem::factory()->create([
        'title' => 'Dokumentasi Hilang',
        'image_path' => 'osis/gallery/tidak-ada.jpg',
    ]);
    $outsideGallery = GalleryItem::factory()->create([
        'title' => 'Dokumentasi Luar Direktori',
        'image_path' => 'osis/news/bukan-galeri.jpg',
    ]);
    Storage::disk('public')->put('osis/news/bukan-galeri.jpg', 'news-bytes');

    $response = $this->actingAs($user)
        ->get(route('admin.homepage-media.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/homepage-media/index')
            ->where('slots.hero.media_id', $heroMedia->id)
            ->where('slots.hero.title', 'Hero Utama Aktif')
            ->where('slots.hero.image_url', Storage::disk('public')->url($heroPath))
            ->where('slots.hero.is_placeholder', false)
            ->where('slots.hero.has_active_media', true)
            ->where('slots.banner.media_id', $bannerMedia->id)
            ->where('slots.banner.title', 'Banner Pengenalan Aktif')
            ->where('slots.banner.image_url', Storage::disk('public')->url($bannerPath))
            ->where('slots.banner.is_placeholder', false)
            ->where('slots.banner.has_active_media', true)
            ->has('items', 2)
            ->where('items.0.id', $bannerMedia->id)
            ->where('items.0.is_active_banner', true)
            ->where('items.0.is_active_hero', false)
            ->where('items.1.id', $heroMedia->id)
            ->where('items.1.is_active_hero', true)
            ->where('items.1.is_active_banner', false)
            ->has('items.0', fn (Assert $item) => $item
                ->hasAll(['id', 'title', 'position', 'position_label', 'image_url', 'is_active_hero', 'is_active_banner'])
                ->missing('image_path')
                ->etc(),
            )
            ->has('galleryItems', 1)
            ->where('galleryItems.0.id', $usableGallery->id)
            ->where('galleryItems.0.title', 'Dokumentasi Layak')
            ->where('galleryItems.0.image_url', Storage::disk('public')->url($usableGallery->image_path))
            ->missing('galleryItems.0.image_path')
            ->etc(),
        );

    expect($response->getContent())
        ->not->toContain('"'.$heroPath.'"')
        ->not->toContain('"'.$bannerPath.'"')
        ->not->toContain('"'.$usableGallery->image_path.'"')
        ->not->toContain($missingGallery->image_path)
        ->not->toContain($outsideGallery->image_path)
        ->not->toContain('"image_path"');
});

test('admin homepage media index paginates library items and avoids n plus one queries', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->seed(HomepageSlotSeeder::class);

    $mediaItems = HomepageMedia::factory()->count(14)->create();
    app(ActivateMediaSlot::class)->handle(HomepagePosition::Hero, $mediaItems->first());

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $response = $this->actingAs($user)->get(route('admin.homepage-media.index'));
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    $response->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 12)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.total', 14),
        );

    expect(count($queries))->toBeLessThanOrEqual(7);

    $this->actingAs($user)
        ->get(route('admin.homepage-media.index', ['page' => 99]))
        ->assertRedirect(route('admin.homepage-media.index', ['page' => 2]));
});

test('homepage media can be created with jpg, jpeg, png, and webp uploads', function (string $filename, string $expectedExtension) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'title' => '  Foto Upacara OSIS  ',
            'position' => HomepagePosition::Banner->value,
            'image_path' => UploadedFile::fake()->image($filename, 640, 400),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    $media = HomepageMedia::query()->sole();

    expect($media->title)->toBe('Foto Upacara OSIS')
        ->and($media->position)->toBe(HomepagePosition::Banner)
        ->and($media->image_path)->toStartWith(MediaDirectory::Homepage->directory().'/')
        ->and($media->image_path)->toEndWith('.'.$expectedExtension)
        ->and(Storage::disk('public')->exists($media->image_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([$media->image_path])
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Foto beranda "Foto Upacara OSIS" berhasil ditambahkan.',
        ]);
})->with([
    'jpg' => ['hero.jpg', 'jpg'],
    'jpeg' => ['hero.jpeg', 'jpg'],
    'png' => ['hero.png', 'png'],
    'webp' => ['hero.webp', 'webp'],
]);

test('homepage media validation enforces required fields and length limits', function (array $overrides, array $expectedErrorFields) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload(array_merge([
            'image_path' => UploadedFile::fake()->image('valid.jpg', 200, 200),
        ], $overrides)))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect(HomepageMedia::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([]);
})->with([
    'missing title' => [['title' => '__UNSET__'], ['title']],
    'blank title' => [['title' => '   '], ['title']],
    'title exceeds 255 chars' => [['title' => str_repeat('a', HomepageMedia::MAX_TITLE_LENGTH + 1)], ['title']],
    'missing position' => [['position' => '__UNSET__'], ['position']],
    'invalid position' => [['position' => 'sidebar'], ['position']],
    'missing image source' => [['image_path' => '__UNSET__'], ['image_path']],
]);

test('homepage media validation accepts exact max title boundary', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $maxTitle = str_repeat('m', HomepageMedia::MAX_TITLE_LENGTH);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'title' => $maxTitle,
            'image_path' => UploadedFile::fake()->image('batas.jpg', 200, 200),
        ]))
        ->assertSessionHasNoErrors();

    expect(HomepageMedia::query()->sole()->title)->toBe($maxTitle);
});

test('homepage media rejects invalid uploads, svg, oversized files, external urls, base64, and manual paths', function (mixed $invalidFile) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'image_path' => $invalidFile,
        ]))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('image_path');

    expect(HomepageMedia::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([]);
})->with([
    'svg upload' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'hero.svg',
        '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
    ),
    'spoofed svg with jpg extension' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'spoofed.jpg',
        '<svg xmlns="http://www.w3.org/2000/svg"><rect width="10" height="10"/></svg>',
    ),
    'invalid image content' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'fake.png',
        'plain text bytes',
    ),
    'gif upload' => fn (): UploadedFile => UploadedFile::fake()->image('animasi.gif', 100, 100),
    'pdf upload' => fn (): UploadedFile => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf'),
    'oversized 5121 KB upload' => fn (): UploadedFile => UploadedFile::fake()->image('besar.jpg', 100, 100)->size(5121),
    'external url string' => 'https://example.com/hero.jpg',
    'base64 data uri' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'manual storage path string' => 'osis/homepage/manual.jpg',
]);

test('homepage media can be updated without replacing its image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminHomepageMediaTestImage('tetap.jpg');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Judul Awal',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->put(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
            'title' => '  Judul Diperbarui  ',
            'position' => HomepagePosition::Banner->value,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    $media->refresh();

    expect($media->title)->toBe('Judul Diperbarui')
        ->and($media->position)->toBe(HomepagePosition::Banner)
        ->and($media->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->exists($existingPath))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([$existingPath]);
});

test('homepage media can be updated with a new upload and removes the previous file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminHomepageMediaTestImage('lama.jpg');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Foto Lama',
        'image_path' => $oldPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
            '_method' => 'PUT',
            'title' => 'Foto Baru',
            'image_path' => UploadedFile::fake()->image('baru.png', 320, 200),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    $media->refresh();

    expect($media->title)->toBe('Foto Baru')
        ->and($media->image_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists($media->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([$media->image_path]);
});

test('selecting a gallery image copies it into independent homepage media storage', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $galleryItem = createAdminHomepageMediaGalleryItem(['title' => 'Kegiatan Bakti Sosial']);
    $galleryPath = $galleryItem->image_path;
    $galleryBytes = Storage::disk('public')->get($galleryPath);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'title' => 'Hero Dari Galeri',
            'position' => HomepagePosition::Hero->value,
            'source_gallery_item_id' => $galleryItem->id,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    $media = HomepageMedia::query()->sole();

    expect($media->image_path)->not->toBe($galleryPath)
        ->and($media->image_path)->toStartWith(MediaDirectory::Homepage->directory().'/')
        ->and(Storage::disk('public')->exists($media->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($galleryPath))->toBeTrue()
        ->and(Storage::disk('public')->get($media->image_path))->toBe($galleryBytes)
        ->and($media->image_url)->toBe(Storage::disk('public')->url($media->image_path));
});

test('gallery picker rejects unusable, missing, outside-directory, or unknown gallery items and raw paths', function (string $scenario) {
    Storage::fake('public');

    $user = User::factory()->create();

    $galleryId = match ($scenario) {
        'missing file' => GalleryItem::factory()->create(['image_path' => 'osis/gallery/hilang.jpg'])->id,
        'outside gallery directory' => GalleryItem::factory()->create(['image_path' => 'osis/news/lain.jpg'])->id,
        'empty path' => GalleryItem::factory()->create(['image_path' => ''])->id,
        'unknown gallery' => 999999,
        default => 999999,
    };

    if ($scenario === 'outside gallery directory') {
        Storage::disk('public')->put(
            'osis/news/lain.jpg',
            (string) UploadedFile::fake()->image('lain.jpg', 200, 200)->getContent(),
        );
    }

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'source_gallery_item_id' => $galleryId,
        ]))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('source_gallery_item_id');

    expect(HomepageMedia::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([]);
})->with([
    'missing file' => ['missing file'],
    'outside gallery directory' => ['outside gallery directory'],
    'empty path' => ['empty path'],
    'unknown gallery' => ['unknown gallery'],
]);

test('raw arbitrary path fields cannot become the homepage media image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    Storage::disk('public')->put(
        'osis/homepage/manual.jpg',
        (string) UploadedFile::fake()->image('manual.jpg', 200, 200)->getContent(),
    );

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'source_image_path' => 'osis/homepage/manual.jpg',
            'image_url' => 'https://example.com/hero.jpg',
        ]))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('image_path');

    expect(HomepageMedia::query()->count())->toBe(0);
});

test('submitting both an upload and a gallery image is rejected on create and update', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $galleryItem = createAdminHomepageMediaGalleryItem();
    $existingPath = storeAdminHomepageMediaTestImage('existing.jpg');
    $media = HomepageMedia::factory()->hero()->create(['image_path' => $existingPath]);

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'image_path' => UploadedFile::fake()->image('baru.jpg', 200, 200),
            'source_gallery_item_id' => $galleryItem->id,
        ]))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('source_gallery_item_id');

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
            '_method' => 'PUT',
            'image_path' => UploadedFile::fake()->image('baru.jpg', 200, 200),
            'source_gallery_item_id' => $galleryItem->id,
        ]))
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('source_gallery_item_id');

    expect(HomepageMedia::query()->count())->toBe(1)
        ->and($media->fresh()?->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([$existingPath])
        ->and(Storage::disk('public')->exists($galleryItem->image_path))->toBeTrue();
});

test('gallery source and copied homepage media stay independent across replacements and deletions', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $galleryItem = createAdminHomepageMediaGalleryItem(['title' => 'Galeri Sumber']);
    $originalGalleryPath = $galleryItem->image_path;
    $originalBytes = Storage::disk('public')->get($originalGalleryPath);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'title' => 'Media Salinan Galeri',
            'source_gallery_item_id' => $galleryItem->id,
        ]))
        ->assertSessionHasNoErrors();

    $media = HomepageMedia::query()->sole();
    $copiedPath = $media->image_path;

    expect($copiedPath)->not->toBe($originalGalleryPath)
        ->and(Storage::disk('public')->get($copiedPath))->toBe($originalBytes);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $galleryItem), [
            '_method' => 'PUT',
            'title' => 'Galeri Sumber Diubah',
            'description' => 'Deskripsi galeri.',
            'image_path' => UploadedFile::fake()->image('galeri-baru.png', 400, 300),
        ])
        ->assertSessionHasNoErrors();

    $replacedGalleryPath = (string) $galleryItem->fresh()?->image_path;

    expect(Storage::disk('public')->exists($originalGalleryPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($copiedPath))->toBeTrue()
        ->and(Storage::disk('public')->get($copiedPath))->toBe($originalBytes);

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $media))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($copiedPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($replacedGalleryPath))->toBeTrue();

    $this->actingAs($user)
        ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
            'title' => 'Media Salinan Kedua',
            'source_gallery_item_id' => $galleryItem->id,
        ]))
        ->assertSessionHasNoErrors();

    $secondMedia = HomepageMedia::query()->sole();
    $secondCopiedPath = $secondMedia->image_path;
    $secondBytes = Storage::disk('public')->get($replacedGalleryPath);

    $this->actingAs($user)
        ->delete(route('admin.gallery.destroy', $galleryItem))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($replacedGalleryPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($secondCopiedPath))->toBeTrue()
        ->and(Storage::disk('public')->get($secondCopiedPath))->toBe($secondBytes);
});

test('failed persistence during create cleans up uploaded and copied files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $galleryItem = createAdminHomepageMediaGalleryItem();
    $galleryPath = $galleryItem->image_path;

    HomepageMedia::saving(static function (HomepageMedia $media): void {
        if ($media->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated persistence failure');
        }
    });

    try {
        foreach ([
            ['image_path' => UploadedFile::fake()->image('orphan.jpg', 200, 200)],
            ['source_gallery_item_id' => $galleryItem->id],
        ] as $source) {
            try {
                $this->withoutExceptionHandling()
                    ->actingAs($user)
                    ->post(route('admin.homepage-media.store'), adminHomepageMediaPayload([
                        'title' => 'Trigger Failure',
                        ...$source,
                    ]));
            } catch (RuntimeException) {
                // Expected simulated failure.
            }
        }

        expect(HomepageMedia::query()->count())->toBe(0)
            ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([])
            ->and(Storage::disk('public')->exists($galleryPath))->toBeTrue();
    } finally {
        HomepageMedia::flushEventListeners();
    }
});

test('failed update preserves the previous image and cleans up the new file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminHomepageMediaTestImage('aman.jpg');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Aman',
        'image_path' => $oldPath,
    ]);

    HomepageMedia::updating(static function (HomepageMedia $updatingMedia): void {
        if ($updatingMedia->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated update failure');
        }
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
                    '_method' => 'PUT',
                    'title' => 'Trigger Failure',
                    'image_path' => UploadedFile::fake()->image('orphan-update.png', 200, 200),
                ]));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect($media->fresh()?->image_path)->toBe($oldPath)
            ->and(Storage::disk('public')->allFiles('osis/homepage'))->toBe([$oldPath]);
    } finally {
        HomepageMedia::flushEventListeners();
    }
});

test('after-commit cleanup failure does not delete the newly committed homepage media image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminHomepageMediaTestImage('lama-commit.jpg');

    $media = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Bersih',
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
            ->post(route('admin.homepage-media.update', $media), adminHomepageMediaPayload([
                '_method' => 'PUT',
                'title' => 'Media Bersih Diperbarui',
                'image_path' => UploadedFile::fake()->image('baru-commit.png', 200, 200),
            ]));
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated after-commit cleanup failure');
    }

    $media->refresh();

    expect($media->title)->toBe('Media Bersih Diperbarui')
        ->and($media->image_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists($media->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeTrue();
});

test('deleting homepage media protects shared paths if referenced by another record', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $sharedPath = storeAdminHomepageMediaTestImage('shared.jpg');

    $first = HomepageMedia::factory()->hero()->create(['image_path' => $sharedPath]);
    $second = HomepageMedia::factory()->banner()->create(['image_path' => $sharedPath]);

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $first))
        ->assertSessionHasNoErrors();

    expect(HomepageMedia::query()->whereKey($first->id)->exists())->toBeFalse()
        ->and(HomepageMedia::query()->whereKey($second->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeTrue();

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $second))
        ->assertSessionHasNoErrors();

    expect(Storage::disk('public')->exists($sharedPath))->toBeFalse();
});

test('homepage media activation supports hero, banner, idempotency, both slots, and independent replacement', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->seed(HomepageSlotSeeder::class);

    $heroPath = storeAdminHomepageMediaTestImage('hero.jpg');
    $bannerPath = storeAdminHomepageMediaTestImage('banner.jpg');
    $replacementPath = storeAdminHomepageMediaTestImage('replacement.jpg');

    $heroMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero A',
        'image_path' => $heroPath,
    ]);
    $bannerMedia = HomepageMedia::factory()->banner()->create([
        'title' => 'Banner B',
        'image_path' => $bannerPath,
    ]);
    $sharedMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Bersama',
        'image_path' => $replacementPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.activate', $heroMedia), [
            'slot' => HomepagePosition::Hero->value,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    $this->actingAs($user)
        ->post(route('admin.homepage-media.activate', $bannerMedia), [
            'slot' => HomepagePosition::Banner->value,
        ])
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($heroMedia->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.activate', $heroMedia), [
            'slot' => HomepagePosition::Hero->value,
        ])
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($heroMedia->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.activate', $sharedMedia), [
            'slot' => HomepagePosition::Hero->value,
        ])
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($sharedMedia->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id);

    $this->actingAs($user)
        ->post(route('admin.homepage-media.activate', $sharedMedia), [
            'slot' => HomepagePosition::Banner->value,
        ])
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBe($sharedMedia->id)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($sharedMedia->id);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('media.hero.title', 'Media Bersama')
            ->where('media.hero.image_url', Storage::disk('public')->url($replacementPath))
            ->where('media.hero.is_placeholder', false)
            ->where('media.banner.title', 'Media Bersama')
            ->where('media.banner.image_url', Storage::disk('public')->url($replacementPath))
            ->where('media.banner.is_placeholder', false),
        );
});

test('activation rejects invalid slot values and uses the transactional ActivateMediaSlot action', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->seed(HomepageSlotSeeder::class);

    $media = HomepageMedia::factory()->hero()->create([
        'image_path' => storeAdminHomepageMediaTestImage('media.jpg'),
    ]);

    $this->actingAs($user)
        ->from(route('admin.homepage-media.index'))
        ->post(route('admin.homepage-media.activate', $media), [
            'slot' => 'footer',
        ])
        ->assertRedirect(route('admin.homepage-media.index'))
        ->assertSessionHasErrors('slot');

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBeNull();

    $this->app->instance(ActivateMediaSlot::class, new class extends ActivateMediaSlot
    {
        public function handle(HomepagePosition $slot, HomepageMedia $media): HomepageSlot
        {
            return DB::transaction(function () use ($slot, $media): HomepageSlot {
                parent::handle($slot, $media);

                throw new RuntimeException('Simulated activation transaction failure');
            });
        }
    });

    try {
        $this->withoutExceptionHandling()
            ->actingAs($user)
            ->post(route('admin.homepage-media.activate', $media), [
                'slot' => HomepagePosition::Hero->value,
            ]);
    } catch (RuntimeException) {
        // Expected rollback trigger.
    }

    expect(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBeNull();
});

test('deleting active media clears only matching slots, preserves both slot rows, and restores public fallback', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $this->seed(HomepageSlotSeeder::class);
    $placeholderUrl = app(ResolveImageUrl::class)->placeholderUrl();

    $heroPath = storeAdminHomepageMediaTestImage('hero-delete.jpg');
    $bannerPath = storeAdminHomepageMediaTestImage('banner-keep.jpg');

    $heroMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Hero Dihapus',
        'image_path' => $heroPath,
    ]);
    $bannerMedia = HomepageMedia::factory()->banner()->create([
        'title' => 'Banner Tetap',
        'image_path' => $bannerPath,
    ]);

    $activate = app(ActivateMediaSlot::class);
    $activate->handle(HomepagePosition::Hero, $heroMedia);
    $activate->handle(HomepagePosition::Banner, $bannerMedia);

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $heroMedia))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.homepage-media.index'));

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBeNull()
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBe($bannerMedia->id)
        ->and(Storage::disk('public')->exists($heroPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($bannerPath))->toBeTrue();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('media.hero.title', null)
            ->where('media.hero.image_url', $placeholderUrl)
            ->where('media.hero.is_placeholder', true)
            ->where('media.banner.title', 'Banner Tetap')
            ->where('media.banner.image_url', Storage::disk('public')->url($bannerPath))
            ->where('media.banner.is_placeholder', false),
        );

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $bannerMedia))
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBeNull()
        ->and(Storage::disk('public')->exists($bannerPath))->toBeFalse();

    $sharedPath = storeAdminHomepageMediaTestImage('shared-both.jpg');
    $sharedMedia = HomepageMedia::factory()->hero()->create([
        'title' => 'Media Kedua Slot',
        'image_path' => $sharedPath,
    ]);

    $activate->handle(HomepagePosition::Hero, $sharedMedia);
    $activate->handle(HomepagePosition::Banner, $sharedMedia);

    $this->actingAs($user)
        ->delete(route('admin.homepage-media.destroy', $sharedMedia))
        ->assertSessionHasNoErrors();

    expect(HomepageSlot::query()->count())->toBe(2)
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Hero)->sole()->homepage_media_id)->toBeNull()
        ->and(HomepageSlot::query()->where('slot', HomepagePosition::Banner)->sole()->homepage_media_id)->toBeNull()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeFalse();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('media.hero.image_url', $placeholderUrl)
            ->where('media.hero.is_placeholder', true)
            ->where('media.banner.image_url', $placeholderUrl)
            ->where('media.banner.is_placeholder', true),
        );
});
