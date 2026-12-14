<?php

use App\Concerns\GeneratesUniqueSlug;
use App\Models\NewsArticle;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

it('generates lowercase hyphenated slugs from Indonesian titles with transliteration', function (string $title, string $expectedSlug) {
    $article = NewsArticle::query()->create([
        'title' => $title,
        'content' => 'Isi berita lengkap.',
        'published_date' => '2026-03-01',
    ]);

    expect($article->slug)->toBe($expectedSlug)
        ->and($article->fresh()->slug)->toBe($expectedSlug);
})->with([
    'standard indonesian title' => [
        'Pelantikan Pengurus OSIS SMP Baitul Quran',
        'pelantikan-pengurus-osis-smp-baitul-quran',
    ],
    'curly apostrophes and ampersand' => [
        'Bakti Sosial Jum’at Berkah & Musabaqah Hifdzil Qur’an',
        'bakti-sosial-jumat-berkah-musabaqah-hifdzil-quran',
    ],
    'transliterated arabic and diacritics' => [
        'Kajian Al-Qurʼān, Hadīṡ & Café Literasi Remaja',
        'kajian-al-quran-hadis-cafe-literasi-remaja',
    ],
    'extra whitespace and punctuation' => [
        '  Latihan   Dasar: Kepemimpinan (LDKS) — 2026!  ',
        'latihan-dasar-kepemimpinan-ldks-2026',
    ],
]);

it('appends deterministic numeric suffixes for duplicate titles across multiple collisions', function () {
    $first = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Artikel pertama.',
        'published_date' => '2026-03-01',
    ]);

    $second = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Artikel kedua.',
        'published_date' => '2026-03-02',
    ]);

    $third = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Artikel ketiga.',
        'published_date' => '2026-03-03',
    ]);

    $fourth = NewsArticle::query()->create([
        'title' => 'KEGIATAN OSIS!',
        'content' => 'Artikel keempat dengan kapitalisasi dan tanda baca berbeda.',
        'published_date' => '2026-03-04',
    ]);

    expect($first->slug)->toBe('kegiatan-osis')
        ->and($second->slug)->toBe('kegiatan-osis-2')
        ->and($third->slug)->toBe('kegiatan-osis-3')
        ->and($fourth->slug)->toBe('kegiatan-osis-4');
});

it('fills the lowest available numeric suffix when an earlier suffix was removed and stays within 191 chars', function () {
    NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Pertama.',
        'published_date' => '2026-03-01',
    ]);

    NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'slug' => 'kegiatan-osis-3',
        'content' => 'Ketiga manual.',
        'published_date' => '2026-03-02',
    ]);

    $filledGap = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Mengisi celah kedua.',
        'published_date' => '2026-03-03',
    ]);

    expect($filledGap->slug)->toBe('kegiatan-osis-2');

    $longTitle = str_repeat('berita-osis-baitul-quran-', 10);

    $longFirst = NewsArticle::query()->create([
        'title' => $longTitle,
        'content' => 'Judul panjang pertama.',
        'published_date' => '2026-03-04',
    ]);

    $longSecond = NewsArticle::query()->create([
        'title' => $longTitle,
        'content' => 'Judul panjang kedua.',
        'published_date' => '2026-03-05',
    ]);

    expect(strlen($longFirst->slug))->toBeLessThanOrEqual(191)
        ->and(strlen($longSecond->slug))->toBeLessThanOrEqual(191)
        ->and($longSecond->slug)->toBe($longFirst->slug.'-2');
});

it('falls back safely when a title produces an empty or unusable slug', function () {
    $symbolsOnly = NewsArticle::query()->create([
        'title' => '!!! ??? --- ...',
        'content' => 'Judul simbol saja.',
        'published_date' => '2026-03-01',
    ]);

    $emojisOnly = NewsArticle::query()->create([
        'title' => '🔥🔥🔥 🎉',
        'content' => 'Judul emoji saja.',
        'published_date' => '2026-03-02',
    ]);

    $whitespaceOnly = NewsArticle::query()->create([
        'title' => '     ',
        'content' => 'Judul spasi saja.',
        'published_date' => '2026-03-03',
    ]);

    expect($symbolsOnly->slug)->toBe('artikel')
        ->and($emojisOnly->slug)->toBe('artikel-2')
        ->and($whitespaceOnly->slug)->toBe('artikel-3');
});

it('preserves explicitly provided duplicate slugs so the database unique constraint rejects them', function () {
    NewsArticle::query()->create([
        'title' => 'Artikel Satu',
        'slug' => 'slug-eksplisit',
        'content' => 'Isi satu.',
        'published_date' => '2026-03-01',
    ]);

    expect(fn () => NewsArticle::query()->create([
        'title' => 'Artikel Dua',
        'slug' => 'SLUG-EKSPLISIT',
        'content' => 'Isi dua.',
        'published_date' => '2026-03-02',
    ]))->toThrow(QueryException::class);
});

it('keeps the slug stable on updates unless explicitly regenerated', function () {
    $article = NewsArticle::query()->create([
        'title' => 'Pekan Kreativitas Pelajar',
        'content' => 'Konten awal.',
        'published_date' => '2026-03-01',
    ]);

    $originalSlug = $article->slug;
    expect($originalSlug)->toBe('pekan-kreativitas-pelajar');

    $article->update([
        'content' => 'Konten diperbarui.',
        'published_date' => '2026-03-05',
    ]);

    expect($article->fresh()->slug)->toBe($originalSlug);

    $article->update([
        'title' => 'Judul Baru Tanpa Regenerasi',
    ]);

    expect($article->fresh()->title)->toBe('Judul Baru Tanpa Regenerasi')
        ->and($article->fresh()->slug)->toBe($originalSlug);

    $other = NewsArticle::query()->create([
        'title' => 'Judul Regenerasi',
        'content' => 'Artikel lain dengan judul sama.',
        'published_date' => '2026-03-06',
    ]);

    expect($other->slug)->toBe('judul-regenerasi');

    $article->fill(['title' => 'Judul Regenerasi'])
        ->regenerateSlug()
        ->save();

    expect($article->fresh()->slug)->toBe('judul-regenerasi-2');

    $other->regenerateSlug()->save();

    expect($other->fresh()->slug)->toBe('judul-regenerasi');
});

it('resolves news articles by slug on /berita/{slug} and returns 404 for unknown slugs or numeric ids', function () {
    Route::middleware('web')->group(function (): void {
        Route::get('/berita/{slug}', function (NewsArticle $article): JsonResponse {
            return response()->json([
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
            ]);
        })->name('test.news.show.by-slug');

        Route::get('/_test/berita/{newsArticle}', function (NewsArticle $newsArticle): JsonResponse {
            return response()->json([
                'id' => $newsArticle->id,
                'title' => $newsArticle->title,
                'slug' => $newsArticle->slug,
            ]);
        })->name('test.news.show.by-model');
    });

    Route::getRoutes()->refreshNameLookups();

    $first = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Artikel pertama.',
        'published_date' => '2026-03-01',
    ]);

    $second = NewsArticle::query()->create([
        'title' => 'Kegiatan OSIS',
        'content' => 'Artikel kedua.',
        'published_date' => '2026-03-02',
    ]);

    expect($first->getRouteKeyName())->toBe('slug')
        ->and(route('test.news.show.by-slug', $first, false))->toBe('/berita/kegiatan-osis')
        ->and(route('test.news.show.by-slug', $second, false))->toBe('/berita/kegiatan-osis-2');

    $this->get('/berita/kegiatan-osis')
        ->assertOk()
        ->assertExactJson([
            'id' => $first->id,
            'title' => $first->title,
            'slug' => 'kegiatan-osis',
        ]);

    $this->get('/berita/kegiatan-osis-2')
        ->assertOk()
        ->assertExactJson([
            'id' => $second->id,
            'title' => $second->title,
            'slug' => 'kegiatan-osis-2',
        ]);

    $this->get('/berita/KEGIATAN-OSIS')
        ->assertOk()
        ->assertExactJson([
            'id' => $first->id,
            'title' => $first->title,
            'slug' => 'kegiatan-osis',
        ]);

    $this->get('/_test/berita/kegiatan-osis-2')
        ->assertOk()
        ->assertExactJson([
            'id' => $second->id,
            'title' => $second->title,
            'slug' => 'kegiatan-osis-2',
        ]);

    $this->get('/berita/'.$first->id)->assertNotFound();
    $this->get('/berita/artikel-tidak-ditemukan')->assertNotFound();
});

it('supports reusable FormRequest integration for creation, stable edits, and confirmed slug regeneration', function () {
    Route::middleware('web')->group(function (): void {
        Route::post('/_test/admin/berita', function (TestAdminNewsArticleRequest $request): JsonResponse {
            $article = NewsArticle::query()->create($request->articlePayload());

            return response()->json([
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
            ], 201);
        });

        Route::patch('/_test/admin/berita/{newsArticle}', function (
            TestAdminNewsArticleRequest $request,
            NewsArticle $newsArticle,
        ): JsonResponse {
            $newsArticle->update($request->articlePayload($newsArticle));

            return response()->json([
                'id' => $newsArticle->id,
                'title' => $newsArticle->title,
                'slug' => $newsArticle->slug,
            ]);
        });
    });

    $createResponse = $this->postJson('/_test/admin/berita', [
        'title' => 'Seminar Pendidikan Karakter',
        'content' => 'Konten seminar.',
        'published_date' => '2026-03-10',
    ]);

    $createResponse->assertCreated()
        ->assertJson([
            'title' => 'Seminar Pendidikan Karakter',
            'slug' => 'seminar-pendidikan-karakter',
        ]);

    $article = NewsArticle::query()->findOrFail($createResponse->json('id'));

    $this->patchJson('/_test/admin/berita/'.$article->slug, [
        'title' => 'Seminar Pendidikan Karakter 2026',
        'content' => 'Konten diperbarui tanpa regenerasi.',
        'published_date' => '2026-03-11',
    ])->assertOk()
        ->assertJson([
            'title' => 'Seminar Pendidikan Karakter 2026',
            'slug' => 'seminar-pendidikan-karakter',
        ]);

    $this->patchJson('/_test/admin/berita/'.$article->slug, [
        'title' => 'Seminar Pendidikan Karakter Nasional',
        'content' => 'Konten diperbarui dengan false flag.',
        'published_date' => '2026-03-12',
        'regenerate_slug' => false,
    ])->assertOk()
        ->assertJson([
            'title' => 'Seminar Pendidikan Karakter Nasional',
            'slug' => 'seminar-pendidikan-karakter',
        ]);

    $this->patchJson('/_test/admin/berita/'.$article->slug, [
        'title' => 'Seminar Pendidikan Karakter Nasional',
        'content' => 'Konten diperbarui dengan konfirmasi.',
        'published_date' => '2026-03-12',
        'regenerate_slug' => 'invalid-boolean',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['regenerate_slug']);

    $this->patchJson('/_test/admin/berita/'.$article->slug, [
        'title' => 'Seminar Pendidikan Karakter Nasional',
        'content' => 'Konten diperbarui dengan konfirmasi.',
        'published_date' => '2026-03-12',
        'regenerate_slug' => true,
    ])->assertOk()
        ->assertJson([
            'title' => 'Seminar Pendidikan Karakter Nasional',
            'slug' => 'seminar-pendidikan-karakter-nasional',
        ]);

    expect($article->fresh()->slug)->toBe('seminar-pendidikan-karakter-nasional');
});

class TestAdminNewsArticleRequest extends FormRequest
{
    use GeneratesUniqueSlug;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'published_date' => ['required', 'date'],
            ...$this->slugRegenerationRules(),
        ];
    }

    /**
     * @return array{title: string, slug: string, content: string, published_date: string}
     */
    public function articlePayload(?NewsArticle $existing = null): array
    {
        $title = (string) $this->validated('title');

        return [
            'title' => $title,
            'slug' => $this->resolveSlugForRequest(
                modelClass: NewsArticle::class,
                title: $title,
                existing: $existing,
                confirmRegeneration: $this->boolean('regenerate_slug'),
            ),
            'content' => (string) $this->validated('content'),
            'published_date' => (string) $this->validated('published_date'),
        ];
    }
}
