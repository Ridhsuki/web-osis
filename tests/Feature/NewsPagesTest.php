<?php

use App\Actions\Media\ResolveImageUrl;
use App\Models\FinanceTransaction;
use App\Models\NewsArticle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array<string, mixed>
 */
function newsPageProps(TestResponse $response): array
{
    $page = $response->viewData('page');

    return is_array($page) ? $page['props'] : [];
}

test('berita route renders the news index inertia page with public layout', function () {
    expect(route('news.index'))->toBe(url('/berita'));

    $app = file_get_contents(resource_path('js/app.tsx'));

    expect($app)
        ->toContain("import PublicLayout from '@/layouts/public-layout';")
        ->toContain("default:\n                return PublicLayout;");

    $this->get('/berita')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/index')
            ->has('articles', 0)
            ->where('pagination.current_page', 1)
            ->where('pagination.last_page', 1)
            ->where('pagination.per_page', 4)
            ->where('pagination.total', 0),
        );
});

test('berita index orders articles newest first with deterministic id tie-breakers and paginates 4 per page', function () {
    $baseDate = CarbonImmutable::parse('2026-03-01');

    $oldest = NewsArticle::factory()->create([
        'title' => 'Berita Terlama',
        'published_date' => $baseDate->toDateString(),
    ]);
    $secondOldest = NewsArticle::factory()->create([
        'title' => 'Berita Kedua Terlama',
        'published_date' => $baseDate->addDays(1)->toDateString(),
    ]);
    $middle = NewsArticle::factory()->create([
        'title' => 'Berita Ketiga',
        'published_date' => $baseDate->addDays(2)->toDateString(),
    ]);
    $tiedEarlier = NewsArticle::factory()->create([
        'title' => 'Berita Tanggal Sama Pertama',
        'published_date' => $baseDate->addDays(3)->toDateString(),
    ]);
    $tiedLater = NewsArticle::factory()->create([
        'title' => 'Berita Tanggal Sama Kedua',
        'published_date' => $baseDate->addDays(3)->toDateString(),
    ]);
    $newest = NewsArticle::factory()->create([
        'title' => 'Berita Terbaru',
        'content' => "Paragraf pertama   dengan spasi.\n\nParagraf kedua berita terbaru.",
        'published_date' => $baseDate->addDays(4)->toDateString(),
    ]);

    $pageOne = $this->get('/berita')->assertOk();

    $pageOne->assertInertia(fn (Assert $page) => $page
        ->component('news/index')
        ->has('articles', 4)
        ->where('articles.0.id', $newest->id)
        ->where('articles.1.id', $tiedLater->id)
        ->where('articles.2.id', $tiedEarlier->id)
        ->where('articles.3.id', $middle->id)
        ->where('articles.0.published_date', '2026-03-05')
        ->where('articles.0.excerpt', 'Paragraf pertama dengan spasi. Paragraf kedua berita terbaru.')
        ->has('articles.0', fn (Assert $article) => $article
            ->hasAll(['id', 'title', 'slug', 'excerpt', 'published_date', 'image_url'])
            ->missing('content')
            ->missing('image_path')
            ->missing('created_at')
            ->missing('updated_at'),
        )
        ->where('pagination.current_page', 1)
        ->where('pagination.last_page', 2)
        ->where('pagination.per_page', 4)
        ->where('pagination.total', 6)
        ->where('pagination.from', 1)
        ->where('pagination.to', 4),
    );

    $props = newsPageProps($pageOne);
    $pageUrls = collect($props['pagination']['links'])
        ->pluck('url')
        ->filter()
        ->values();

    expect($pageUrls->contains(fn (string $url): bool => str_contains($url, 'page=2')))->toBeTrue();

    $this->get('/berita?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/index')
            ->has('articles', 2)
            ->where('articles.0.id', $secondOldest->id)
            ->where('articles.1.id', $oldest->id)
            ->where('pagination.current_page', 2)
            ->where('pagination.last_page', 2)
            ->where('pagination.from', 5)
            ->where('pagination.to', 6),
        );

    $this->get('/berita?page=99')
        ->assertRedirect(route('news.index', ['page' => 2]));
});

test('berita index truncates long excerpts safely and hides raw article bodies', function () {
    $longBody = str_repeat('Kegiatan pembinaan karakter pelajar OSIS SMP Baitul Quran Yogyakarta. ', 10);

    $article = NewsArticle::factory()->create([
        'title' => 'Artikel Panjang',
        'content' => $longBody,
        'published_date' => '2026-03-10',
    ]);

    $response = $this->get('/berita')->assertOk();
    $props = newsPageProps($response);
    $excerpt = $props['articles'][0]['excerpt'];

    expect(mb_strlen($excerpt))->toBeLessThanOrEqual(183)
        ->and($excerpt)->not->toBe($article->content)
        ->and($response->getContent())->not->toContain($longBody);
});

test('berita detail resolves by slug, returns full payload, and returns 404 for unknown slugs or numeric ids', function () {
    Storage::fake('public');
    Storage::disk('public')->put('osis/news/pelantikan.jpg', 'news-image-bytes');

    $article = NewsArticle::factory()->create([
        'title' => 'Pelantikan Pengurus OSIS',
        'slug' => 'pelantikan-pengurus-osis',
        'content' => "Paragraf pertama.\n\nParagraf kedua.",
        'image_path' => 'osis/news/pelantikan.jpg',
        'published_date' => '2026-03-15',
    ]);

    $missingImageArticle = NewsArticle::factory()->withoutImage()->create([
        'title' => 'Artikel Tanpa Sampul',
        'slug' => 'artikel-tanpa-sampul',
        'published_date' => '2026-03-14',
    ]);

    $missingFileArticle = NewsArticle::factory()->create([
        'title' => 'Artikel Berkas Hilang',
        'slug' => 'artikel-berkas-hilang',
        'image_path' => 'osis/news/hilang.jpg',
        'published_date' => '2026-03-13',
    ]);

    $placeholder = app(ResolveImageUrl::class)->placeholderUrl();

    expect(route('news.show', $article, false))->toBe('/berita/pelantikan-pengurus-osis');

    $this->get('/berita')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/index')
            ->has('articles', 3)
            ->where('articles.0.id', $article->id)
            ->where('articles.0.image_url', Storage::disk('public')->url('osis/news/pelantikan.jpg'))
            ->where('articles.1.id', $missingImageArticle->id)
            ->where('articles.1.image_url', $placeholder)
            ->where('articles.2.id', $missingFileArticle->id)
            ->where('articles.2.image_url', $placeholder),
        );

    $this->get('/berita/pelantikan-pengurus-osis')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('news/show')
            ->where('auth.user', null)
            ->where('article.id', $article->id)
            ->where('article.title', 'Pelantikan Pengurus OSIS')
            ->where('article.slug', 'pelantikan-pengurus-osis')
            ->where('article.content', "Paragraf pertama.\n\nParagraf kedua.")
            ->where('article.published_date', '2026-03-15')
            ->where('article.image_url', Storage::disk('public')->url('osis/news/pelantikan.jpg'))
            ->has('article', fn (Assert $item) => $item
                ->hasAll(['id', 'title', 'slug', 'content', 'published_date', 'image_url'])
                ->missing('image_path')
                ->missing('created_at')
                ->missing('updated_at'),
            ),
        );

    $this->get('/berita/PELANTIKAN-PENGURUS-OSIS')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('article.id', $article->id),
        );

    $this->get('/berita/'.$missingImageArticle->slug)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('article.image_url', $placeholder),
        );

    $missingFileResponse = $this->get('/berita/'.$missingFileArticle->slug)->assertOk();
    $missingFileResponse->assertInertia(fn (Assert $page) => $page
        ->where('article.image_url', $placeholder)
        ->where('relatedArticles.0.image_url', Storage::disk('public')->url('osis/news/pelantikan.jpg'))
        ->where('relatedArticles.1.image_url', $placeholder),
    );
    expect($missingFileResponse->getContent())->not->toContain('osis/news/hilang.jpg');

    $this->get('/berita/'.$article->id)->assertNotFound();
    $this->get('/berita/artikel-yang-tidak-ada')->assertNotFound();
});

test('berita detail selects up to two newest other articles without duplicates', function () {
    $oldest = NewsArticle::factory()->create([
        'title' => 'Artikel Pertama',
        'published_date' => '2026-03-01',
    ]);
    $second = NewsArticle::factory()->create([
        'title' => 'Artikel Kedua',
        'published_date' => '2026-03-02',
    ]);
    $third = NewsArticle::factory()->create([
        'title' => 'Artikel Ketiga',
        'published_date' => '2026-03-03',
    ]);
    $newest = NewsArticle::factory()->create([
        'title' => 'Artikel Keempat',
        'published_date' => '2026-03-03',
    ]);

    $this->get(route('news.show', $newest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('relatedArticles', 2)
            ->where('relatedArticles.0.id', $third->id)
            ->where('relatedArticles.1.id', $second->id)
            ->has('relatedArticles.0', fn (Assert $related) => $related
                ->hasAll(['id', 'title', 'slug', 'excerpt', 'published_date', 'image_url'])
                ->missing('content')
                ->missing('image_path')
                ->missing('created_at')
                ->missing('updated_at'),
            ),
        );

    $props = newsPageProps($this->get(route('news.show', $newest))->assertOk());
    $relatedIds = collect($props['relatedArticles'])->pluck('id')->all();

    expect($relatedIds)
        ->toHaveCount(2)
        ->not->toContain($newest->id)
        ->and(array_unique($relatedIds))->toHaveCount(2);

    $oldest->delete();
    $second->delete();

    $this->get(route('news.show', $newest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('relatedArticles', 1)
            ->where('relatedArticles.0.id', $third->id),
        );

    $third->delete();

    $this->get(route('news.show', $newest))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('relatedArticles', 0),
        );
});

test('berita preserves multiple newlines and treats html-like body content as plain text', function () {
    $rawContent = "Paragraf pembuka.\n\n\n<script>alert('xss')</script> & <strong>Teks Biasa</strong>\nBaris penutup.";

    $article = NewsArticle::factory()->create([
        'title' => 'Uji Keamanan Konten',
        'content' => $rawContent,
        'published_date' => '2026-03-20',
    ]);

    $response = $this->get(route('news.show', $article))->assertOk();

    $response->assertInertia(fn (Assert $page) => $page
        ->where('article.content', $rawContent)
        ->where('article.published_date', '2026-03-20'),
    );

    $showPage = file_get_contents(resource_path('js/pages/news/show.tsx'));
    $indexPage = file_get_contents(resource_path('js/pages/news/index.tsx'));
    $dateHelper = file_get_contents(resource_path('js/lib/format-date.ts'));

    expect($showPage)
        ->toContain('whitespace-pre-line')
        ->toContain('{article.content}')
        ->not->toContain('dangerouslySetInnerHTML')
        ->not->toContain('innerHTML');

    expect($indexPage)
        ->not->toContain('dangerouslySetInnerHTML')
        ->not->toContain('innerHTML');

    expect($dateHelper)
        ->toContain("new Intl.DateTimeFormat('id-ID'")
        ->toContain("timeZone: 'UTC'");
});

test('berita pages never expose finance transactions, administrator details, or image paths', function () {
    FinanceTransaction::factory()->create([
        'description' => 'Transaksi kas rahasia',
        'amount' => 123456789,
    ]);
    $admin = User::factory()->create([
        'username' => 'admin.berita',
        'email' => 'admin.berita@example.test',
    ]);

    $article = NewsArticle::factory()->withImage('osis/news/rahasia.jpg')->create();

    foreach ([route('news.index'), route('news.show', $article)] as $url) {
        $response = $this->get($url)->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->missing('finance')
            ->missing('financeTransactions')
            ->where('auth.user', null)
            ->etc(),
        );

        expect($response->getContent())
            ->not->toContain('Transaksi kas rahasia')
            ->not->toContain('123456789')
            ->not->toContain('admin.berita')
            ->not->toContain($admin->email)
            ->not->toContain('osis/news/rahasia.jpg')
            ->not->toContain('image_path');
    }
});

test('berita index and detail keep query counts bounded and paginate in sql without loading all rows', function () {
    $measureQueries = function (string $url): array {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get($url)->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return $queries;
    };

    $smallArticles = NewsArticle::factory()->count(3)->create();
    $smallIndexQueries = $measureQueries(route('news.index'));
    $smallShowQueries = $measureQueries(route('news.show', $smallArticles->first()));

    NewsArticle::factory()->count(20)->create();
    $largeIndexQueries = $measureQueries(route('news.index'));
    $largeShowQueries = $measureQueries(route('news.show', $smallArticles->first()));

    expect(count($largeIndexQueries))->toBe(count($smallIndexQueries))
        ->and(count($largeIndexQueries))->toBeLessThanOrEqual(4)
        ->and(count($largeShowQueries))->toBe(count($smallShowQueries))
        ->and(count($largeShowQueries))->toBeLessThanOrEqual(4);

    $selectQuery = collect($largeIndexQueries)
        ->pluck('query')
        ->first(fn (string $sql): bool => ! str_contains(strtolower($sql), 'count(*)')
            && (str_contains(strtolower($sql), 'from "news_articles"') || str_contains(strtolower($sql), 'from `news_articles`')));

    expect($selectQuery)->not->toBeNull()
        ->and(strtolower((string) $selectQuery))->toContain('limit 4');
});

test('berita pages, home page, and navbar keep slug routing and active navigation contracts', function () {
    $indexPage = file_get_contents(resource_path('js/pages/news/index.tsx'));
    $showPage = file_get_contents(resource_path('js/pages/news/show.tsx'));
    $homePage = file_get_contents(resource_path('js/pages/home.tsx'));
    $navbar = file_get_contents(resource_path('js/components/public-navbar.tsx'));
    $currentUrlHook = file_get_contents(resource_path('js/hooks/use-current-url.ts'));

    expect($indexPage)
        ->toContain('Belum ada berita yang dipublikasikan')
        ->toContain('newsShow.url(article.slug)')
        ->toContain('formatIndonesianDate(')
        ->toContain('NewsPaginationControls');

    expect($showPage)
        ->toContain('newsIndex.url()')
        ->toContain('Kembali ke Daftar Berita')
        ->toContain('newsShow.url(related.slug)')
        ->toContain('Artikel Lainnya')
        ->toContain('formatIndonesianDate(');

    expect($homePage)
        ->toContain('href={`/berita/${article.slug}`}')
        ->toContain('href="/berita"');

    expect($navbar)
        ->toContain('isCurrentOrParentUrl(href)')
        ->toContain("aria-current={active ? 'page' : undefined}");

    expect($currentUrlHook)
        ->toContain('urlToCompare.startsWith(path)');
});
