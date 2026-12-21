<?php

namespace App\Actions\Seo;

use App\Http\Controllers\GalleryController;
use App\Http\Controllers\NewsArticleController;
use App\Models\GalleryItem;
use App\Models\NewsArticle;
use Carbon\CarbonInterface;

/**
 * Build the deterministic list of canonical, publicly indexable URLs for the XML sitemap.
 *
 * Student/member routes (`/anggota`, `/divisi`), private routes, authentication routes,
 * and non-published articles are intentionally excluded.
 *
 * @phpstan-type SitemapEntry array{loc: string, lastmod: string|null}
 */
class BuildSitemap
{
    public function __construct(private readonly BuildSeoMetadata $buildSeoMetadata) {}

    /**
     * Build ordered, unique sitemap entries anchored to the configured application origin.
     *
     * @return list<SitemapEntry>
     */
    public function entries(): array
    {
        $entries = [];
        $seenLocations = [];

        $append = function (string $location, ?string $lastmod = null) use (&$entries, &$seenLocations): void {
            if (isset($seenLocations[$location])) {
                return;
            }

            $seenLocations[$location] = true;
            $entries[] = [
                'loc' => $location,
                'lastmod' => $lastmod,
            ];
        };

        $append($this->buildSeoMetadata->canonicalUrl('/'));

        $articles = NewsArticle::query()
            ->published()
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->get(['id', 'slug', 'published_date', 'updated_at']);

        $newsLastPage = max(1, (int) ceil($articles->count() / NewsArticleController::PER_PAGE));

        for ($page = 1; $page <= $newsLastPage; $page++) {
            $pageArticles = $articles->forPage($page, NewsArticleController::PER_PAGE);

            $append(
                $this->buildSeoMetadata->canonicalUrl(
                    '/berita',
                    $page > 1 ? ['page' => $page] : [],
                ),
                $this->latestTimestamp($pageArticles->pluck('updated_at')),
            );
        }

        foreach ($articles as $article) {
            $append(
                $this->buildSeoMetadata->canonicalUrl(route('news.show', $article, absolute: false)),
                $article->updated_at?->toAtomString(),
            );
        }

        $galleryItems = GalleryItem::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get(['id', 'created_at', 'updated_at']);

        $galleryLastPage = max(1, (int) ceil($galleryItems->count() / GalleryController::PER_PAGE));

        for ($page = 1; $page <= $galleryLastPage; $page++) {
            $pageItems = $galleryItems->forPage($page, GalleryController::PER_PAGE);

            $append(
                $this->buildSeoMetadata->canonicalUrl(
                    '/galeri',
                    $page > 1 ? ['page' => $page] : [],
                ),
                $this->latestTimestamp($pageItems->pluck('updated_at')),
            );
        }

        return $entries;
    }

    /**
     * Resolve the newest reliable modification timestamp from a collection of timestamps.
     *
     * @param  iterable<int, mixed>  $timestamps
     */
    private function latestTimestamp(iterable $timestamps): ?string
    {
        $latest = null;

        foreach ($timestamps as $timestamp) {
            if (! $timestamp instanceof CarbonInterface) {
                continue;
            }

            if ($latest === null || $timestamp->greaterThan($latest)) {
                $latest = $timestamp;
            }
        }

        return $latest?->toAtomString();
    }
}
