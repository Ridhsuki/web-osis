<?php

namespace App\Http\Controllers;

use App\Actions\Seo\BuildSeoMetadata;
use App\Models\NewsArticle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class NewsArticleController extends Controller
{
    public const int PER_PAGE = 4;

    private const int RELATED_LIMIT = 2;

    private const int EXCERPT_LENGTH = 180;

    public function __construct(private readonly BuildSeoMetadata $buildSeoMetadata) {}

    /**
     * Render the paginated public Berita index ordered newest first.
     */
    public function index(): Response|RedirectResponse
    {
        $articles = NewsArticle::query()
            ->published()
            ->select([
                'id',
                'title',
                'slug',
                'content',
                'image_path',
                'published_date',
            ])
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        if ($articles->currentPage() > $articles->lastPage()) {
            return redirect()->route(
                'news.index',
                $articles->lastPage() > 1 ? ['page' => $articles->lastPage()] : [],
            );
        }

        $links = $articles->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('news/index', [
            'seo' => $this->buildSeoMetadata->forNewsIndex(
                $articles->currentPage(),
                $articles->lastPage(),
                $articles->getCollection()->first()?->image_url,
            ),
            'articles' => $articles
                ->getCollection()
                ->map(fn (NewsArticle $article): array => $this->toCardPayload($article))
                ->all(),
            'pagination' => [
                'current_page' => $articles->currentPage(),
                'last_page' => $articles->lastPage(),
                'per_page' => $articles->perPage(),
                'total' => $articles->total(),
                'from' => $articles->firstItem(),
                'to' => $articles->lastItem(),
                'links' => $links
                    ->map(fn (array $link, int $index): array => [
                        'label' => match ($index) {
                            0 => 'Sebelumnya',
                            $lastLinkIndex => 'Berikutnya',
                            default => (string) $link['label'],
                        },
                        'url' => $link['url'],
                        'active' => (bool) $link['active'],
                    ])
                    ->all(),
            ],
        ]);
    }

    /**
     * Render a single Berita detail page resolved by slug with two related articles.
     */
    public function show(NewsArticle $slug): Response
    {
        abort_unless($slug->isPublished(), 404);

        $relatedArticles = NewsArticle::query()
            ->published()
            ->whereKeyNot($slug->id)
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->limit(self::RELATED_LIMIT)
            ->get([
                'id',
                'title',
                'slug',
                'content',
                'image_path',
                'published_date',
            ])
            ->map(fn (NewsArticle $article): array => $this->toCardPayload($article))
            ->all();

        return Inertia::render('news/show', [
            'seo' => $this->buildSeoMetadata->forNewsShow($slug),
            'article' => [
                'id' => $slug->id,
                'title' => $slug->title,
                'slug' => $slug->slug,
                'content' => $slug->content,
                'published_date' => $slug->published_date->toDateString(),
                'image_url' => $slug->image_url,
            ],
            'relatedArticles' => $relatedArticles,
        ]);
    }

    /**
     * Map a news article to its public card payload without exposing raw body or storage path.
     *
     * @return array{id: int, title: string, slug: string, excerpt: string, published_date: string, image_url: string}
     */
    private function toCardPayload(NewsArticle $article): array
    {
        return [
            'id' => $article->id,
            'title' => $article->title,
            'slug' => $article->slug,
            'excerpt' => Str::limit(Str::squish($article->content), self::EXCERPT_LENGTH),
            'published_date' => $article->published_date->toDateString(),
            'image_url' => $article->image_url,
        ];
    }
}
