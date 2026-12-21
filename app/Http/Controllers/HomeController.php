<?php

namespace App\Http\Controllers;

use App\Actions\Homepage\ResolveActiveHomepageMedia;
use App\Actions\Seo\BuildSeoMetadata;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __construct(
        private readonly ResolveActiveHomepageMedia $resolveActiveHomepageMedia,
        private readonly BuildSeoMetadata $buildSeoMetadata,
    ) {}

    /**
     * Render the public Beranda page with the approved homepage sections.
     */
    public function __invoke(): Response
    {
        $media = $this->resolveActiveHomepageMedia->handle();
        $divisions = Division::query()
            ->withCount('members')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'sort_order']);

        return Inertia::render('home', [
            'media' => $media,
            'seo' => $this->buildSeoMetadata->forHome($media),
            'statistics' => [
                'members' => Member::query()->count(),
                'divisions' => $divisions->count(),
            ],
            'pillars' => $this->pillars(),
            'divisions' => $divisions
                ->map(fn (Division $division): array => [
                    'id' => $division->id,
                    'name' => $division->name,
                    'sort_order' => $division->sort_order,
                    'members_count' => (int) $division->members_count,
                ])
                ->all(),
            'featuredMembers' => $this->featuredMembers(),
            'latestNews' => $this->latestNews(),
            'latestGallery' => $this->latestGallery(),
        ]);
    }

    /**
     * Get the organization pillars in their approved display order.
     *
     * @return array<int, array{id: int, title: string, description: string, avatar_url: string}>
     */
    private function pillars(): array
    {
        return Pillar::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'title', 'description', 'avatar_path'])
            ->map(fn (Pillar $pillar): array => [
                'id' => $pillar->id,
                'title' => $pillar->title,
                'description' => $pillar->description,
                'avatar_url' => $pillar->avatar_url,
            ])
            ->all();
    }

    /**
     * Get the four featured members using the prototype selection rule (oldest first).
     *
     * @return array<int, array{id: int, name: string, gender: string, gender_label: string, photo_url: string, division_name: string}>
     */
    private function featuredMembers(): array
    {
        return Member::query()
            ->with('division:id,name')
            ->orderBy('id')
            ->limit(4)
            ->get(['id', 'division_id', 'name', 'gender', 'photo_path'])
            ->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'gender' => $member->gender->value,
                'gender_label' => $member->gender->label(),
                'photo_url' => $member->photo_url,
                'division_name' => $member->division->name,
            ])
            ->all();
    }

    /**
     * Get the three newest published news articles, newest first.
     *
     * @return array<int, array{id: int, title: string, slug: string, excerpt: string, published_date: string, published_date_label: string, image_url: string}>
     */
    private function latestNews(): array
    {
        return NewsArticle::query()
            ->published()
            ->orderByDesc('published_date')
            ->orderByDesc('id')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'content', 'published_date', 'image_path'])
            ->map(function (NewsArticle $article): array {
                $publishedDate = CarbonImmutable::parse($article->published_date);
                $publishedDate->locale('id');

                return [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'excerpt' => Str::limit(Str::squish($article->content), 180),
                    'published_date' => $publishedDate->toDateString(),
                    'published_date_label' => $publishedDate->translatedFormat('j F Y'),
                    'image_url' => $article->image_url,
                ];
            })
            ->all();
    }

    /**
     * Get the four newest gallery items, newest first.
     *
     * @return array<int, array{id: int, title: string, description: string, image_url: string}>
     */
    private function latestGallery(): array
    {
        return GalleryItem::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'title', 'description', 'image_path'])
            ->map(fn (GalleryItem $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'description' => $item->description,
                'image_url' => $item->image_url,
            ])
            ->all();
    }
}
