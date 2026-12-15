<?php

use App\Actions\Media\DeleteImage;
use App\Actions\Media\ResolveImageUrl;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Models\GalleryItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Read the Inertia page props from a public gallery response.
 *
 * @return array<string, mixed>
 */
function adminGalleryPublicProps(TestResponse $response): array
{
    $page = $response->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

/**
 * Store a real gallery image on the faked public disk for lifecycle assertions.
 */
function storeAdminGalleryTestImage(string $filename = 'photo.jpg'): string
{
    return app(StoreImage::class)->handle(
        UploadedFile::fake()->image($filename, 800, 450),
        MediaDirectory::Gallery,
    );
}

/**
 * Build a valid gallery item payload with a fresh required image upload.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function adminGalleryCreatePayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Dokumentasi Kegiatan OSIS',
        'description' => 'Foto dokumentasi kegiatan OSIS SMP Baitul Quran Yogyakarta.',
        'image_path' => UploadedFile::fake()->image('gallery.jpg', 800, 450),
    ], $overrides);
}

test('guests cannot access any admin gallery endpoint', function () {
    Storage::fake('public');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Terlindungi',
        'image_path' => 'osis/gallery/terlindungi.jpg',
    ]);

    $this->get(route('admin.gallery.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.gallery.store'), adminGalleryCreatePayload([
        'title' => 'Foto Tamu',
    ]))->assertRedirect(route('login'));

    $this->put(route('admin.gallery.update', $item), [
        'title' => 'Foto Diubah Tamu',
        'description' => 'Perubahan tamu.',
    ])->assertRedirect(route('login'));

    $this->patch(route('admin.gallery.update', $item), [
        'title' => 'Foto Diubah Tamu Patch',
        'description' => 'Perubahan tamu patch.',
    ])->assertRedirect(route('login'));

    $this->delete(route('admin.gallery.destroy', $item))
        ->assertRedirect(route('login'));

    expect(GalleryItem::query()->count())->toBe(1)
        ->and($item->fresh()?->title)->toBe('Foto Terlindungi')
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([]);
});

test('authenticated administrators can view the gallery grid ordered newest first without image_path leakage', function () {
    Storage::fake('public');

    $user = User::factory()->withoutEmail()->create();
    $storedPath = storeAdminGalleryTestImage('kegiatan.jpg');

    $olderItem = GalleryItem::factory()->create([
        'title' => 'Foto Lama',
        'description' => 'Dokumentasi kegiatan lama.',
        'image_path' => $storedPath,
        'created_at' => CarbonImmutable::parse('2026-03-01 08:00:00'),
        'updated_at' => CarbonImmutable::parse('2026-03-01 08:00:00'),
    ]);

    $newerItem = GalleryItem::factory()->create([
        'title' => 'Foto Terbaru',
        'description' => 'Dokumentasi kegiatan terbaru.',
        'image_path' => 'osis/gallery/hilang.jpg',
        'created_at' => CarbonImmutable::parse('2026-03-05 08:00:00'),
        'updated_at' => CarbonImmutable::parse('2026-03-05 08:00:00'),
    ]);

    $placeholderUrl = app(ResolveImageUrl::class)->placeholderUrl();

    $response = $this->actingAs($user)
        ->get(route('admin.gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/gallery/index')
            ->has('items', 2)
            ->has('items.0', fn (Assert $item) => $item
                ->where('id', $newerItem->id)
                ->where('title', 'Foto Terbaru')
                ->where('description', 'Dokumentasi kegiatan terbaru.')
                ->where('image_url', $placeholderUrl)
                ->missing('image_path')
                ->etc(),
            )
            ->has('items.1', fn (Assert $item) => $item
                ->where('id', $olderItem->id)
                ->where('image_url', Storage::disk('public')->url($storedPath))
                ->missing('image_path')
                ->etc(),
            )
            ->where('pagination.per_page', 12)
            ->where('pagination.total', 2),
        );

    expect($response->getContent())
        ->not->toContain('osis/gallery/kegiatan.jpg')
        ->not->toContain('"image_path"');
});

test('admin gallery index paginates 12 per page, redirects out-of-range pages, and renders an empty state', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/gallery/index')
            ->has('items', 0)
            ->where('pagination.total', 0)
            ->where('pagination.last_page', 1),
        );

    GalleryItem::factory()->count(13)->create();

    $this->actingAs($user)
        ->get(route('admin.gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 12)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 2)
            ->where('pagination.total', 13),
        );

    $this->actingAs($user)
        ->get(route('admin.gallery.index', ['page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 1)
            ->where('pagination.current_page', 2),
        );

    $this->actingAs($user)
        ->get(route('admin.gallery.index', ['page' => 99]))
        ->assertRedirect(route('admin.gallery.index', ['page' => 2]));
});

test('gallery item creation without an image is rejected and creates no record', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('admin.gallery.index'))
        ->post(route('admin.gallery.store'), [
            'title' => 'Foto Tanpa Gambar',
            'description' => 'Keterangan tanpa gambar.',
        ])
        ->assertRedirect(route('admin.gallery.index'))
        ->assertSessionHasErrors('image_path');

    $this->actingAs($user)
        ->from(route('admin.gallery.index'))
        ->post(route('admin.gallery.store'), [
            'title' => 'Foto Tanpa Gambar',
            'description' => 'Keterangan tanpa gambar.',
            'image_path' => '',
        ])
        ->assertRedirect(route('admin.gallery.index'))
        ->assertSessionHasErrors('image_path');

    expect(GalleryItem::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([]);
});

test('gallery item creation with a valid image stores the file and the relative path', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
            'title' => '  Pelantikan Pengurus OSIS  ',
            'description' => '  Dokumentasi pelantikan pengurus OSIS.  ',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item = GalleryItem::query()->sole();

    expect($item->title)->toBe('Pelantikan Pengurus OSIS')
        ->and($item->description)->toBe('Dokumentasi pelantikan pengurus OSIS.')
        ->and($item->image_path)->toStartWith('osis/gallery/')
        ->and($item->image_path)->toEndWith('.jpg')
        ->and(Storage::disk('public')->exists($item->image_path))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$item->image_path])
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Foto galeri "Pelantikan Pengurus OSIS" berhasil ditambahkan.',
        ]);
});

test('gallery item creation accepts jpg, jpeg, png, and webp uploads', function (string $filename, string $expectedExtension) {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
            'image_path' => UploadedFile::fake()->image($filename, 640, 480),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item = GalleryItem::query()->sole();

    expect($item->image_path)->toEndWith('.'.$expectedExtension)
        ->and(Storage::disk('public')->exists($item->image_path))->toBeTrue();
})->with([
    'jpg' => ['kegiatan.jpg', 'jpg'],
    'jpeg' => ['kegiatan.jpeg', 'jpg'],
    'png' => ['kegiatan.png', 'png'],
    'webp' => ['kegiatan.webp', 'webp'],
]);

test('gallery validation enforces the title and description database limits', function (array $overrides, array $expectedErrorFields) {
    Storage::fake('public');

    $user = User::factory()->create();

    $payload = adminGalleryCreatePayload($overrides);

    foreach ($overrides as $key => $value) {
        if ($value === '__UNSET__') {
            unset($payload[$key]);
        }
    }

    $this->actingAs($user)
        ->from(route('admin.gallery.index'))
        ->post(route('admin.gallery.store'), $payload)
        ->assertRedirect(route('admin.gallery.index'))
        ->assertSessionHasErrors($expectedErrorFields);

    expect(GalleryItem::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([]);
})->with([
    'missing title' => [['title' => '__UNSET__'], ['title']],
    'blank title' => [['title' => '   '], ['title']],
    'title exceeds 255 chars' => [['title' => str_repeat('a', GalleryItem::MAX_TITLE_LENGTH + 1)], ['title']],
    'missing description' => [['description' => '__UNSET__'], ['description']],
    'blank description' => [['description' => '   '], ['description']],
    'description exceeds max length' => [['description' => str_repeat('d', GalleryItem::MAX_DESCRIPTION_LENGTH + 1)], ['description']],
]);

test('gallery validation accepts exact title and description boundary lengths', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $maxTitle = str_repeat('t', GalleryItem::MAX_TITLE_LENGTH);
    $maxDescription = str_repeat('k', GalleryItem::MAX_DESCRIPTION_LENGTH);

    $this->actingAs($user)
        ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
            'title' => $maxTitle,
            'description' => $maxDescription,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item = GalleryItem::query()->sole();

    expect($item->title)->toBe($maxTitle)
        ->and($item->description)->toBe($maxDescription);
});

test('gallery validation rejects invalid image uploads without deleting the existing image or creating orphans', function (mixed $invalidFile) {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminGalleryTestImage('existing.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Stabil',
        'description' => 'Keterangan stabil.',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->from(route('admin.gallery.index'))
        ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
            'title' => 'Foto Gagal',
            'image_path' => $invalidFile,
        ]))
        ->assertRedirect(route('admin.gallery.index'))
        ->assertSessionHasErrors('image_path');

    $this->actingAs($user)
        ->from(route('admin.gallery.index'))
        ->post(route('admin.gallery.update', $item), [
            '_method' => 'PUT',
            'title' => 'Foto Stabil',
            'description' => 'Keterangan stabil.',
            'image_path' => $invalidFile,
        ])
        ->assertRedirect(route('admin.gallery.index'))
        ->assertSessionHasErrors('image_path');

    expect(GalleryItem::query()->count())->toBe(1)
        ->and($item->fresh()?->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$existingPath]);
})->with([
    'svg upload' => fn (): UploadedFile => UploadedFile::fake()->createWithContent(
        'photo.svg',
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
    'external url string' => 'https://example.com/gallery.jpg',
    'base64 data uri' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ',
    'manual internal path string' => 'osis/gallery/manual-path.jpg',
]);

test('updating title and description without a replacement image preserves the stored file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminGalleryTestImage('tetap.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Judul Awal',
        'description' => 'Keterangan awal.',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $item), [
            '_method' => 'PUT',
            'title' => 'Judul Diperbarui',
            'description' => 'Keterangan diperbarui.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item->refresh();

    expect($item->title)->toBe('Judul Diperbarui')
        ->and($item->description)->toBe('Keterangan diperbarui.')
        ->and($item->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->exists($existingPath))->toBeTrue()
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$existingPath])
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Foto galeri "Judul Diperbarui" berhasil diperbarui.',
        ]);
});

test('updating with a valid replacement image stores the new file and removes the old file after commit', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminGalleryTestImage('lama.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Ganti',
        'description' => 'Keterangan ganti.',
        'image_path' => $oldPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $item), [
            '_method' => 'PUT',
            'title' => 'Foto Ganti Gambar',
            'description' => 'Keterangan ganti gambar.',
            'image_path' => UploadedFile::fake()->image('baru.png', 800, 450),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item->refresh();

    expect($item->image_path)->not->toBe($oldPath)
        ->and($item->image_path)->toStartWith('osis/gallery/')
        ->and($item->image_path)->toEndWith('.png')
        ->and(Storage::disk('public')->exists((string) $item->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$item->image_path]);
});

test('post with method spoofing updates a gallery item without replacing its image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminGalleryTestImage('spoof-keep.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Spoofing',
        'description' => 'Keterangan awal.',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $item), [
            '_method' => 'PUT',
            'title' => 'Foto Spoofing Diperbarui',
            'description' => 'Keterangan diperbarui.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item->refresh();

    expect($item->title)->toBe('Foto Spoofing Diperbarui')
        ->and($item->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->exists($existingPath))->toBeTrue();
});

test('post with method spoofing replaces a gallery image through multipart upload', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminGalleryTestImage('spoof-old.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Spoofing Ganti',
        'description' => 'Keterangan awal.',
        'image_path' => $oldPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $item), [
            '_method' => 'PUT',
            'title' => 'Foto Spoofing Ganti',
            'description' => 'Keterangan diperbarui.',
            'image_path' => UploadedFile::fake()->image('spoof-new.webp', 800, 450),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    $item->refresh();

    expect($item->image_path)->not->toBe($oldPath)
        ->and($item->image_path)->toEndWith('.webp')
        ->and(Storage::disk('public')->exists((string) $item->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeFalse();
});

test('an ordinary post to the gallery update url is rejected without method spoofing', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminGalleryTestImage('tanpa-spoofing.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Tanpa Spoofing',
        'description' => 'Keterangan awal.',
        'image_path' => $existingPath,
    ]);

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $item), [
            'title' => 'Foto Diubah Tanpa Spoofing',
            'description' => 'Keterangan diubah.',
        ])
        ->assertMethodNotAllowed();

    $item->refresh();

    expect($item->title)->toBe('Foto Tanpa Spoofing')
        ->and($item->image_path)->toBe($existingPath)
        ->and(Storage::disk('public')->exists($existingPath))->toBeTrue();
});

test('failed database persistence during gallery create or image replacement cleans up the new file and preserves the old file', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $existingPath = storeAdminGalleryTestImage('aman.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Aman',
        'description' => 'Keterangan aman.',
        'image_path' => $existingPath,
    ]);

    GalleryItem::saving(static function (GalleryItem $savingItem): void {
        if ($savingItem->title === 'Trigger Failure') {
            throw new RuntimeException('Simulated persistence failure');
        }
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
                    'title' => 'Trigger Failure',
                ]));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$existingPath]);

        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->post(route('admin.gallery.update', $item), [
                    '_method' => 'PUT',
                    'title' => 'Trigger Failure',
                    'description' => 'Keterangan gagal.',
                    'image_path' => UploadedFile::fake()->image('orphan-update.png', 800, 450),
                ]);
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect($item->fresh()?->image_path)->toBe($existingPath)
            ->and(Storage::disk('public')->allFiles('osis/gallery'))->toBe([$existingPath]);
    } finally {
        GalleryItem::flushEventListeners();
    }
});

test('after-commit cleanup failure does not delete the committed replacement gallery image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $oldPath = storeAdminGalleryTestImage('bersih.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Bersih',
        'description' => 'Keterangan bersih.',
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
            ->post(route('admin.gallery.update', $item), [
                '_method' => 'PUT',
                'title' => 'Foto Bersih Diperbarui',
                'description' => 'Keterangan bersih diperbarui.',
                'image_path' => UploadedFile::fake()->image('bersih-baru.png', 800, 450),
            ]);
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Simulated after-commit cleanup failure');
    }

    $item->refresh();

    expect($item->title)->toBe('Foto Bersih Diperbarui')
        ->and($item->image_path)->not->toBe($oldPath)
        ->and(Storage::disk('public')->exists((string) $item->image_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($oldPath))->toBeTrue();
});

test('deleting a gallery item removes its managed image after commit without deleting shared or other files', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $deletedPath = storeAdminGalleryTestImage('dihapus.jpg');
    $otherPath = storeAdminGalleryTestImage('lain.jpg');
    $sharedPath = storeAdminGalleryTestImage('shared.jpg');

    $itemToDelete = GalleryItem::factory()->create([
        'title' => 'Foto Dihapus',
        'description' => 'Keterangan dihapus.',
        'image_path' => $deletedPath,
    ]);
    $otherItem = GalleryItem::factory()->create([
        'title' => 'Foto Lain',
        'description' => 'Keterangan lain.',
        'image_path' => $otherPath,
    ]);
    $sharedOne = GalleryItem::factory()->create([
        'title' => 'Foto Shared 1',
        'description' => 'Keterangan shared 1.',
        'image_path' => $sharedPath,
    ]);
    $sharedTwo = GalleryItem::factory()->create([
        'title' => 'Foto Shared 2',
        'description' => 'Keterangan shared 2.',
        'image_path' => $sharedPath,
    ]);

    $this->actingAs($user)
        ->delete(route('admin.gallery.destroy', $itemToDelete))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    expect(GalleryItem::query()->whereKey($itemToDelete->id)->exists())->toBeFalse()
        ->and(Storage::disk('public')->exists($deletedPath))->toBeFalse()
        ->and(Storage::disk('public')->exists($otherPath))->toBeTrue()
        ->and($otherItem->fresh()?->image_path)->toBe($otherPath)
        ->and(session('inertia.flash_data.toast'))->toBe([
            'type' => 'success',
            'message' => 'Foto galeri "Foto Dihapus" berhasil dihapus.',
        ]);

    $this->actingAs($user)
        ->delete(route('admin.gallery.destroy', $sharedOne))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.gallery.index'));

    expect(GalleryItem::query()->whereKey($sharedOne->id)->exists())->toBeFalse()
        ->and(GalleryItem::query()->whereKey($sharedTwo->id)->exists())->toBeTrue()
        ->and(Storage::disk('public')->exists($sharedPath))->toBeTrue();
});

test('failed database deletion does not delete the referenced gallery image prematurely', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $imagePath = storeAdminGalleryTestImage('dilindungi.jpg');

    $item = GalleryItem::factory()->create([
        'title' => 'Foto Dilindungi',
        'description' => 'Keterangan dilindungi.',
        'image_path' => $imagePath,
    ]);

    GalleryItem::deleting(static function (): void {
        throw new RuntimeException('Simulated delete failure');
    });

    try {
        try {
            $this->withoutExceptionHandling()
                ->actingAs($user)
                ->delete(route('admin.gallery.destroy', $item));
        } catch (RuntimeException) {
            // Expected simulated failure.
        }

        expect(GalleryItem::query()->whereKey($item->id)->exists())->toBeTrue()
            ->and(Storage::disk('public')->exists($imagePath))->toBeTrue();
    } finally {
        GalleryItem::flushEventListeners();
    }
});

test('public gallery reflects created, updated, and deleted admin gallery items with working pagination', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    GalleryItem::factory()->count(11)->create();

    $this->actingAs($user)
        ->post(route('admin.gallery.store'), adminGalleryCreatePayload([
            'title' => 'Foto Publik Baru',
            'description' => 'Keterangan foto publik baru.',
        ]))
        ->assertSessionHasNoErrors();

    $created = GalleryItem::query()->where('title', 'Foto Publik Baru')->sole();
    $createdUrl = Storage::disk('public')->url((string) $created->image_path);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->has('items', 12)
            ->where('items.0.id', $created->id)
            ->where('items.0.title', 'Foto Publik Baru')
            ->where('items.0.description', 'Keterangan foto publik baru.')
            ->where('items.0.image_url', $createdUrl)
            ->missing('items.0.image_path')
            ->where('pagination.per_page', 12)
            ->where('pagination.last_page', 1)
            ->where('pagination.total', 12),
        );

    GalleryItem::factory()->create(['title' => 'Foto Publik Keduabelas']);

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 12)
            ->where('pagination.last_page', 2)
            ->where('pagination.total', 13),
        );

    $this->actingAs($user)
        ->post(route('admin.gallery.update', $created), [
            '_method' => 'PUT',
            'title' => 'Foto Publik Diperbarui',
            'description' => 'Keterangan diperbarui publik.',
            'image_path' => UploadedFile::fake()->image('publik-baru.png', 800, 450),
        ])
        ->assertSessionHasNoErrors();

    $created->refresh();
    $updatedUrl = Storage::disk('public')->url((string) $created->image_path);

    $updatedResponse = $this->get(route('gallery.index'))->assertOk();
    $updatedProps = adminGalleryPublicProps($updatedResponse);
    $updatedItem = collect($updatedProps['items'])->firstWhere('id', $created->id);

    expect($updatedItem)->not->toBeNull()
        ->and($updatedItem['title'])->toBe('Foto Publik Diperbarui')
        ->and($updatedItem['description'])->toBe('Keterangan diperbarui publik.')
        ->and($updatedItem['image_url'])->toBe($updatedUrl)
        ->and($updatedItem)->not->toHaveKey('image_path');

    $this->actingAs($user)
        ->delete(route('admin.gallery.destroy', $created))
        ->assertSessionHasNoErrors();

    $this->get(route('gallery.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('items', 12)
            ->where('pagination.total', 12)
            ->where('pagination.last_page', 1),
        );

    $response = $this->get(route('gallery.index'))->assertOk();

    expect($response->getContent())
        ->not->toContain('Foto Publik Diperbarui')
        ->not->toContain('"image_path"');
});

test('admin gallery index executes a bounded number of queries', function () {
    $user = User::factory()->create();

    GalleryItem::factory()->count(12)->create();

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($user)->get(route('admin.gallery.index'))->assertOk();
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect(count($queries))->toBeLessThanOrEqual(5);
});
