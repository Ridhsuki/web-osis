<?php

use App\Actions\Media\ResolveImageUrl;
use App\Models\FinanceTransaction;
use App\Models\GalleryItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function galleryPageProps(TestResponse $response): array
{
    $page = $response->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('galeri route renders the gallery index inertia page with public layout and empty state', function () {
    expect(route('gallery.index'))->toBe(url('/galeri'));

    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($app)
        ->toContain("import PublicLayout from '@/layouts/public-layout';")
        ->toContain("default:\n                return PublicLayout;");

    $this->get('/galeri')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->where('auth.user', null)
            ->has('items', 0)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 1)
            ->where('pagination.per_page', 12)
            ->where('pagination.total', 0)
            ->where('pagination.from', null)
            ->where('pagination.to', null),
        );

    expect(file_get_contents(resource_path('js/pages/gallery/index.tsx')))
        ->toContain('Belum ada foto dokumentasi di galeri')
        ->toContain('<GalleryLightbox')
        ->toContain('items={items}');
});

test('galeri index orders items newest first with deterministic id tie-breakers and paginates 12 per page', function () {
    $baseTime = CarbonImmutable::parse('2026-03-01 08:00:00');

    $oldest = GalleryItem::factory()->create([
        'title' => 'Foto Terlama',
        'created_at' => $baseTime,
        'updated_at' => $baseTime,
    ]);

    for ($i = 2; $i <= 11; $i++) {
        $timestamp = $baseTime->addHours($i);

        GalleryItem::factory()->create([
            'title' => "Foto Urutan {$i}",
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }

    $tiedTime = $baseTime->addHours(12);
    $tiedEarlier = GalleryItem::factory()->create([
        'title' => 'Foto Waktu Sama Pertama',
        'created_at' => $tiedTime,
        'updated_at' => $tiedTime,
    ]);
    $tiedLater = GalleryItem::factory()->create([
        'title' => 'Foto Waktu Sama Kedua',
        'created_at' => $tiedTime,
        'updated_at' => $tiedTime,
    ]);

    $newestTime = $baseTime->addHours(13);
    $newest = GalleryItem::factory()->create([
        'title' => 'Foto Terbaru',
        'description' => 'Dokumentasi kegiatan terbaru OSIS.',
        'created_at' => $newestTime,
        'updated_at' => $newestTime,
    ]);

    $pageOne = $this->get('/galeri')->assertOk();

    $pageOne->assertInertia(fn (Assert $page) => $page
        ->component('gallery/index')
        ->has('items', 12)
        ->where('items.0.id', $newest->id)
        ->where('items.1.id', $tiedLater->id)
        ->where('items.2.id', $tiedEarlier->id)
        ->has('items.0', fn (Assert $item) => $item
            ->hasAll(['id', 'title', 'description', 'image_url', 'alt'])
            ->missing('image_path')
            ->missing('created_at')
            ->missing('updated_at'),
        )
        ->where('pagination.current_page', 1)
        ->where('pagination.last_page', 2)
        ->where('pagination.per_page', 12)
        ->where('pagination.total', 14)
        ->where('pagination.from', 1)
        ->where('pagination.to', 12),
    );

    $props = galleryPageProps($pageOne);
    $links = collect($props['pagination']['links']);
    $pageUrls = $links->pluck('url')->filter()->values();

    expect($links->first()['label'])->toBe('Sebelumnya')
        ->and($links->last()['label'])->toBe('Berikutnya')
        ->and($pageUrls->contains(fn (string $url): bool => str_contains($url, 'page=2')))->toBeTrue();

    $this->get('/galeri?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->has('items', 2)
            ->where('items.1.id', $oldest->id)
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 2)
            ->where('pagination.total', 14)
            ->where('pagination.from', 13)
            ->where('pagination.to', 14),
        );
});

test('galeri handles exactly 1 item and exactly 12 items without extra pages', function () {
    GalleryItem::factory()->create([
        'title' => 'Satu Foto Kegiatan',
    ]);

    $this->get('/galeri')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->has('items', 1)
            ->where('items.0.alt', 'Satu Foto Kegiatan')
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 1)
            ->where('pagination.total', 1),
        );

    $this->get('/galeri?page=5')
        ->assertRedirect(route('gallery.index'));

    GalleryItem::factory()->count(11)->create();

    $this->get('/galeri')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('gallery/index')
            ->has('items', 12)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 1)
            ->where('pagination.total', 12),
        );
});

test('galeri redirects out-of-range page numbers to the last valid page', function () {
    GalleryItem::factory()->count(15)->create();

    $this->get('/galeri?page=99')
        ->assertRedirect(route('gallery.index', ['page' => 2]));
});

test('galeri resolves public image urls, falls back safely on missing files, and computes meaningful alt text', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/gallery/kegiatan-valid.jpg', 'gallery-bytes');

    $validTime = CarbonImmutable::parse('2026-03-10 10:00:00');
    $fallbackTime = CarbonImmutable::parse('2026-03-09 10:00:00');

    $validItem = GalleryItem::factory()->create([
        'title' => "  Pelantikan   Pengurus OSIS \n",
        'image_path' => 'osis/gallery/kegiatan-valid.jpg',
        'description' => 'Dokumentasi pelantikan pengurus.',
        'created_at' => $validTime,
        'updated_at' => $validTime,
    ]);

    $missingFileItem = GalleryItem::factory()->create([
        'title' => '   ',
        'image_path' => 'osis/gallery/hilang.jpg',
        'description' => 'Foto dengan judul kosong dan file hilang.',
        'created_at' => $fallbackTime,
        'updated_at' => $fallbackTime,
    ]);

    $placeholderUrl = app(ResolveImageUrl::class)->placeholderUrl();

    $response = $this->get('/galeri')->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->component('gallery/index')
        ->has('items', 2)
        ->where('items.0.id', $validItem->id)
        ->where('items.0.image_url', Storage::disk('public')->url('osis/gallery/kegiatan-valid.jpg'))
        ->where('items.0.alt', 'Pelantikan Pengurus OSIS')
        ->has('items.0', fn (Assert $item) => $item
            ->hasAll(['id', 'title', 'description', 'image_url', 'alt'])
            ->missing('image_path')
            ->missing('created_at')
            ->missing('updated_at'),
        )
        ->where('items.1.id', $missingFileItem->id)
        ->where('items.1.image_url', $placeholderUrl)
        ->where('items.1.alt', 'Foto dokumentasi kegiatan OSIS'),
    );

    expect($response->getContent())
        ->not->toContain('osis/gallery/hilang.jpg')
        ->not->toContain('"image_path"');
});

test('galeri never leaks admin users or finance records and executes constant query count', function () {
    User::factory()->create([
        'name' => 'Rahasia Pengelola',
        'username' => 'adminrahasia',
        'email' => 'admin-rahasia@example.test',
    ]);
    FinanceTransaction::factory()->create([
        'description' => 'Transaksi Rahasia Kas',
    ]);
    GalleryItem::factory()->count(15)->create();

    DB::enableQueryLog();
    $response = $this->get('/galeri')->assertOk();
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertInertia(fn (Assert $page) => $page
        ->missing('finance')
        ->missing('financeTransactions')
        ->where('auth.user', null)
        ->etc(),
    );

    $content = $response->getContent();

    expect($content)
        ->not->toContain('Rahasia Pengelola')
        ->not->toContain('adminrahasia')
        ->not->toContain('Transaksi Rahasia Kas')
        ->and(count($queries))->toBeLessThanOrEqual(4);
});
