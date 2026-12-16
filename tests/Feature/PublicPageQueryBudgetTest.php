<?php

use App\Actions\Homepage\ActivateMediaSlot;
use App\Enums\HomepagePosition;
use App\Models\Division;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Models\Member;
use App\Models\NewsArticle;
use App\Models\Pillar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Documented query budgets for the five public pages covered by Issue #45.
 *
 * Budgets are the exact query counts observed for a full Inertia page load. They
 * include the single shared `publicSearch` query and every pagination count query.
 * See `docs/performance-review.md` for how each budget was established.
 *
 * @return array<string, int>
 */
function publicPageQueryBudgets(): array
{
    return [
        'home' => 10,
        'divisions' => 4,
        'members' => 6,
        'news' => 3,
        'gallery' => 3,
    ];
}

test('public page query counts stay within their documented budgets as content grows', function () {
    Storage::fake('public');

    $activateSlot = app(ActivateMediaSlot::class);
    $activateSlot->handle(HomepagePosition::Hero, HomepageMedia::factory()->hero()->create());
    $activateSlot->handle(HomepagePosition::Banner, HomepageMedia::factory()->banner()->create());

    $measure = function (string $url): int {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get($url)->assertOk();

        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        return count($queries);
    };

    $measurePublicPages = function () use ($measure): array {
        return [
            'home' => $measure(route('home')),
            'divisions' => $measure(route('divisions.index')),
            'members' => $measure(route('members.index')),
            'news' => $measure(route('news.index')),
            'gallery' => $measure(route('gallery.index')),
        ];
    };

    $seed = function (int $divisions, int $membersPerDivision, int $extras): void {
        Division::factory()->count($divisions)->create()->each(
            function (Division $division) use ($membersPerDivision): void {
                Member::factory()->count($membersPerDivision)->create([
                    'division_id' => $division->id,
                ]);
            },
        );

        Pillar::factory()->count($extras)->create();
        NewsArticle::factory()->count($extras)->create();
        GalleryItem::factory()->count($extras)->create();
    };

    $seed(2, 2, 3);
    $smallDatasetQueries = $measurePublicPages();

    $seed(8, 6, 12);
    $largeDatasetQueries = $measurePublicPages();

    $budgets = publicPageQueryBudgets();

    foreach ($budgets as $page => $budget) {
        expect($largeDatasetQueries[$page])
            ->toBe($smallDatasetQueries[$page], "The {$page} query count changed as related records grew.")
            ->and($largeDatasetQueries[$page])
            ->toBeLessThanOrEqual($budget, "The {$page} page exceeded its documented query budget.");
    }
});
