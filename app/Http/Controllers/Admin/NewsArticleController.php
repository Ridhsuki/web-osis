<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Media\DeleteImage;
use App\Actions\Media\StoreImage;
use App\Enums\MediaDirectory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsArticleRequest;
use App\Http\Requests\Admin\UpdateNewsArticleRequest;
use App\Models\NewsArticle;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;
use Throwable;

class NewsArticleController extends Controller
{
    private const int PER_PAGE = 15;

    private const int EXCERPT_LENGTH = 160;

    /**
     * Display the paginated authenticated news article management directory.
     */
    public function index(): Response|RedirectResponse
    {
        $articles = NewsArticle::query()
            ->select([
                'id',
                'title',
                'slug',
                'content',
                'image_path',
                'published_date',
                'created_at',
            ])
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);

        if ($articles->currentPage() > $articles->lastPage()) {
            return to_route(
                'admin.news.index',
                $articles->lastPage() > 1 ? ['page' => $articles->lastPage()] : [],
            );
        }

        $links = $articles->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;

        return Inertia::render('admin/news/index', [
            'articles' => $articles
                ->getCollection()
                ->map(fn (NewsArticle $article): array => [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'content' => $article->content,
                    'excerpt' => Str::limit(Str::squish($article->content), self::EXCERPT_LENGTH),
                    'published_date' => $article->published_date->toDateString(),
                    'image_url' => $article->image_url,
                    'has_image' => is_string($article->image_path) && $article->image_path !== '',
                    'public_url' => route('news.show', $article->slug, absolute: false),
                ])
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
            'default_published_date' => CarbonImmutable::now()->toDateString(),
        ]);
    }

    /**
     * Store a newly created news article with automatic unique slug and optional cover image.
     */
    public function store(StoreNewsArticleRequest $request, StoreImage $storeImage, DeleteImage $deleteImage): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedImagePath = null;

        try {
            $article = DB::transaction(function () use ($request, $validated, $storeImage, &$uploadedImagePath): NewsArticle {
                $imageFile = $request->file('image_path');

                if ($imageFile instanceof UploadedFile) {
                    $uploadedImagePath = $storeImage->handle($imageFile, MediaDirectory::News);
                }

                return NewsArticle::query()->create([
                    'title' => $validated['title'],
                    'slug' => $request->resolveArticleSlug(),
                    'content' => $validated['content'],
                    'published_date' => CarbonImmutable::parse($validated['published_date'])->toDateString(),
                    'image_path' => $uploadedImagePath,
                ]);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedImagePath !== null) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'gambar sampul']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedImagePath !== null) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Berita "%s" berhasil ditambahkan.', $article->title),
        ]);

        return to_route('admin.news.index');
    }

    /**
     * Update the specified news article, preserving slug stability unless regeneration is explicitly enabled.
     */
    public function update(
        UpdateNewsArticleRequest $request,
        NewsArticle $newsArticle,
        StoreImage $storeImage,
        DeleteImage $deleteImage,
    ): RedirectResponse {
        $validated = $request->validated();
        $uploadedImagePath = null;
        $imageCommitted = false;

        try {
            DB::transaction(function () use ($request, $validated, $newsArticle, $storeImage, &$uploadedImagePath, &$imageCommitted): void {
                // Registered before any model cleanup callbacks so a committed upload is
                // never treated as rollback cleanup when an after-commit callback throws.
                DB::afterCommit(static function () use (&$imageCommitted): void {
                    $imageCommitted = true;
                });

                $attributes = [
                    'title' => $validated['title'],
                    'slug' => $request->resolveArticleSlug($newsArticle),
                    'content' => $validated['content'],
                    'published_date' => CarbonImmutable::parse($validated['published_date'])->toDateString(),
                ];

                $imageFile = $request->file('image_path');

                if ($imageFile instanceof UploadedFile) {
                    $uploadedImagePath = $storeImage->handle($imageFile, MediaDirectory::News);
                    $attributes['image_path'] = $uploadedImagePath;
                }

                $newsArticle->update($attributes);
            });
        } catch (InvalidArgumentException $exception) {
            if ($uploadedImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw ValidationException::withMessages([
                'image_path' => __('validation.image', ['attribute' => 'gambar sampul']),
            ]);
        } catch (Throwable $exception) {
            if ($uploadedImagePath !== null && ! $imageCommitted) {
                $deleteImage->handle($uploadedImagePath);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Berita "%s" berhasil diperbarui.', $newsArticle->title),
        ]);

        return to_route('admin.news.index');
    }

    /**
     * Delete the specified news article and clean up its managed cover image after commit.
     */
    public function destroy(NewsArticle $newsArticle): RedirectResponse
    {
        $articleTitle = $newsArticle->title;

        DB::transaction(static function () use ($newsArticle): void {
            $newsArticle->delete();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Berita "%s" berhasil dihapus.', $articleTitle),
        ]);

        return to_route('admin.news.index');
    }
}
