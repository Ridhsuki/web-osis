<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\NewsArticle;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Number of rows shown in each latest-content dashboard section.
     */
    private const int LATEST_CONTENT_LIMIT = 5;

    /**
     * Render the authenticated admin dashboard with database-backed summaries.
     */
    public function index(): Response
    {
        return Inertia::render('admin/dashboard', [
            'statistics' => $this->statistics(),
            'latestNews' => $this->latestNews(),
            'latestMembers' => $this->latestMembers(),
            'latestGallery' => $this->latestGallery(),
        ]);
    }

    /**
     * Build the dashboard statistic cards from single aggregate queries per model.
     *
     * @return array{divisions: int, members: array{total: int, ikhwan: int, akhwat: int}, news: int, gallery: int}
     */
    private function statistics(): array
    {
        $memberTotals = (array) Member::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN gender = ? THEN 1 ELSE 0 END), 0) AS ikhwan',
                [Gender::Male->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN gender = ? THEN 1 ELSE 0 END), 0) AS akhwat',
                [Gender::Female->value],
            )
            ->toBase()
            ->first();

        return [
            'divisions' => Division::query()->count(),
            'members' => [
                'total' => (int) ($memberTotals['total'] ?? 0),
                'ikhwan' => (int) ($memberTotals['ikhwan'] ?? 0),
                'akhwat' => (int) ($memberTotals['akhwat'] ?? 0),
            ],
            'news' => NewsArticle::query()->count(),
            'gallery' => GalleryItem::query()->count(),
        ];
    }

    /**
     * Get the newest news articles for the dashboard summary.
     *
     * @return array<int, array{id: int, title: string, slug: string, published_date: string, published_date_label: string, image_url: string, url: string}>
     */
    private function latestNews(): array
    {
        return NewsArticle::query()
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->limit(self::LATEST_CONTENT_LIMIT)
            ->get(['id', 'title', 'slug', 'published_date', 'image_path'])
            ->map(function (NewsArticle $article): array {
                $publishedDate = CarbonImmutable::parse($article->published_date);
                $publishedDate->locale('id');

                return [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'published_date' => $publishedDate->toDateString(),
                    'published_date_label' => $publishedDate->translatedFormat('j F Y'),
                    'image_url' => $article->image_url,
                    'url' => route('news.show', $article->slug, absolute: false),
                ];
            })
            ->all();
    }

    /**
     * Get the newest members with their division names for the dashboard summary.
     *
     * @return array<int, array{id: int, name: string, gender_label: string, division_name: string, photo_url: string}>
     */
    private function latestMembers(): array
    {
        return Member::query()
            ->with('division:id,name')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LATEST_CONTENT_LIMIT)
            ->get(['id', 'division_id', 'name', 'gender', 'photo_path', 'created_at'])
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'gender_label' => $member->gender->label(),
                'division_name' => $member->division->name,
                'photo_url' => $member->photo_url,
            ])
            ->all();
    }

    /**
     * Get the newest gallery items for the dashboard summary.
     *
     * @return array<int, array{id: int, title: string, image_url: string}>
     */
    private function latestGallery(): array
    {
        return GalleryItem::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LATEST_CONTENT_LIMIT)
            ->get(['id', 'title', 'image_path', 'created_at'])
            ->map(fn (GalleryItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'image_url' => $item->image_url,
            ])
            ->all();
    }
}
