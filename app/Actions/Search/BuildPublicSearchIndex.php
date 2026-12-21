<?php

namespace App\Actions\Search;

use App\Actions\Media\ResolveImageUrl;
use App\Enums\Gender;
use App\Http\Controllers\DivisionController;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BuildPublicSearchIndex
{
    public function __construct(private readonly ResolveImageUrl $resolveImageUrl) {}

    /**
     * Build the lightweight public search index payload in a single query.
     *
     * Selects only the public fields required for client-side filtering and
     * navigation across divisions, members, and news articles without
     * hydrating Eloquent models or exposing private/internal columns.
     *
     * @return array{
     *     divisions: list<array{id: int, name: string, url: string}>,
     *     members: list<array{id: int, name: string, gender_label: string, photo_url: string, url: string, search_text: string}>,
     *     news: list<array{id: int, title: string, slug: string, url: string, search_text: string}>
     * }
     */
    public function handle(): array
    {
        $divisionsQuery = DB::table('divisions')
            ->selectRaw("'division' as entity_type, id, name as label, '' as secondary_value, '' as extra_value, '' as search_body, sort_order as sort_primary, NULL as sort_date");

        $membersQuery = DB::table('members')
            ->selectRaw("'member' as entity_type, id, name as label, gender as secondary_value, photo_path as extra_value, vision_mission as search_body, 0 as sort_primary, NULL as sort_date");

        $newsQuery = DB::table('news_articles')
            ->whereDate('published_date', '<=', CarbonImmutable::today()->toDateString())
            ->selectRaw("'news' as entity_type, id, title as label, slug as secondary_value, '' as extra_value, content as search_body, 0 as sort_primary, published_date as sort_date");

        $rows = $divisionsQuery
            ->unionAll($membersQuery)
            ->unionAll($newsQuery)
            ->get();

        $divisionRows = [];
        $memberRows = [];
        $newsRows = [];

        foreach ($rows as $row) {
            match ($row->entity_type) {
                'division' => $divisionRows[] = $row,
                'member' => $memberRows[] = $row,
                'news' => $newsRows[] = $row,
                default => null,
            };
        }

        usort($divisionRows, static fn (object $a, object $b): int => ((int) $a->sort_primary <=> (int) $b->sort_primary) ?: ((int) $a->id <=> (int) $b->id));
        usort($memberRows, static fn (object $a, object $b): int => (int) $a->id <=> (int) $b->id);
        usort($newsRows, static fn (object $a, object $b): int => strcmp((string) ($b->sort_date ?? ''), (string) ($a->sort_date ?? '')) ?: ((int) $b->id <=> (int) $a->id));

        $divisionsBaseUrl = route('divisions.index', absolute: false);

        return [
            'divisions' => array_map(
                static function (object $row, int $index) use ($divisionsBaseUrl): array {
                    $page = intdiv($index, DivisionController::PER_PAGE) + 1;
                    $url = $page > 1
                        ? route('divisions.index', ['page' => $page], false)
                        : $divisionsBaseUrl;

                    return [
                        'id' => (int) $row->id,
                        'name' => (string) $row->label,
                        'url' => $url.'#divisi-'.(int) $row->id,
                    ];
                },
                $divisionRows,
                array_keys($divisionRows),
            ),
            'members' => array_map(
                function (object $row): array {
                    $gender = Gender::tryFrom((string) $row->secondary_value);

                    return [
                        'id' => (int) $row->id,
                        'name' => (string) $row->label,
                        'gender_label' => $gender?->label() ?? '',
                        'photo_url' => $this->resolveImageUrl->handle(
                            is_string($row->extra_value) && $row->extra_value !== ''
                                ? $row->extra_value
                                : null,
                        ),
                        'url' => route('members.index', ['q' => (string) $row->label], false),
                        'search_text' => $this->normalizeSearchText($row->search_body),
                    ];
                },
                $memberRows,
            ),
            'news' => array_map(
                fn (object $row): array => [
                    'id' => (int) $row->id,
                    'title' => (string) $row->label,
                    'slug' => (string) $row->secondary_value,
                    'url' => route('news.show', ['slug' => (string) $row->secondary_value], false),
                    'search_text' => $this->normalizeSearchText($row->search_body),
                ],
                $newsRows,
            ),
        ];
    }

    /**
     * Normalize full-text search fields without storing redundant whitespace or casing.
     */
    private function normalizeSearchText(mixed $value): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }

        return mb_strtolower(Str::squish($value), 'UTF-8');
    }
}
