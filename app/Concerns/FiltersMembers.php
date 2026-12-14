<?php

namespace App\Concerns;

use App\Models\Division;
use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

trait FiltersMembers
{
    private const int SEARCH_MAX_LENGTH = 100;

    private const string LIKE_ESCAPE_CHARACTER = '!';

    /**
     * Normalize an incoming division filter against the existing divisions.
     *
     * @param  Collection<int, Division>  $divisions
     */
    protected function normalizedDivisionId(mixed $value, Collection $divisions): ?int
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $candidate = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if ($candidate === false) {
            return null;
        }

        return $divisions->contains('id', $candidate) ? $candidate : null;
    }

    /**
     * Normalize an incoming search term, trimming and capping its length.
     */
    protected function normalizedSearch(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, self::SEARCH_MAX_LENGTH);
    }

    /**
     * Apply the grouped name and vision/mission search conditions.
     *
     * @param  Builder<Member>  $query
     */
    protected function applyMemberSearch(Builder $query, string $search): void
    {
        $term = '%'.$this->escapeLike(mb_strtolower($search, 'UTF-8')).'%';
        $escape = self::LIKE_ESCAPE_CHARACTER;

        $query->where(function (Builder $query) use ($term, $escape): void {
            $query->whereRaw("LOWER(members.name) LIKE ? ESCAPE '{$escape}'", [$term])
                ->orWhereRaw("LOWER(members.vision_mission) LIKE ? ESCAPE '{$escape}'", [$term]);
        });
    }

    /**
     * Escape user wildcards so LIKE treats them as literal characters.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(
            [self::LIKE_ESCAPE_CHARACTER, '%', '_'],
            [
                self::LIKE_ESCAPE_CHARACTER.self::LIKE_ESCAPE_CHARACTER,
                self::LIKE_ESCAPE_CHARACTER.'%',
                self::LIKE_ESCAPE_CHARACTER.'_',
            ],
            $value,
        );
    }
}
