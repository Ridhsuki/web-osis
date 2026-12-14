<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait GeneratesUniqueSlug
{
    /**
     * Normalize a source title into a lowercase, hyphen-separated ASCII slug base.
     */
    public static function normalizeSlugBase(
        string $title,
        int $maxLength = 175,
        string $fallback = 'artikel',
    ): string {
        $boundedLength = max(1, $maxLength);
        $base = Str::slug($title, '-', 'id');
        $base = rtrim(substr($base, 0, $boundedLength), '-');

        if ($base !== '') {
            return $base;
        }

        $normalizedFallback = Str::slug($fallback, '-', 'id');
        $normalizedFallback = rtrim(substr($normalizedFallback, 0, $boundedLength), '-');

        return $normalizedFallback !== '' ? $normalizedFallback : 'artikel';
    }

    /**
     * Generate a unique slug for the given model class from a source title.
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function generateUniqueSlugFor(
        string $modelClass,
        string $title,
        int|string|null $ignoreId = null,
        string $column = 'slug',
        int $maxLength = 191,
        string $fallback = 'artikel',
    ): string {
        $maxBaseLength = $maxLength > 20 ? $maxLength - 16 : max(1, $maxLength - 4);
        $base = static::normalizeSlugBase($title, $maxBaseLength, $fallback);

        $existingSlugs = $modelClass::query()
            ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
            ->where(function (Builder $query) use ($column, $base): void {
                $query->where($column, $base)
                    ->orWhere($column, 'like', $base.'-%');
            })
            ->pluck($column)
            ->all();

        $taken = array_fill_keys(
            array_map(static fn (mixed $slug): string => Str::lower((string) $slug), $existingSlugs),
            true,
        );

        if (! isset($taken[$base])) {
            return $base;
        }

        $suffix = 2;

        while (true) {
            $suffixString = '-'.$suffix;
            $availableLength = max(1, $maxLength - strlen($suffixString));
            $prefix = rtrim(substr($base, 0, $availableLength), '-');
            $candidate = ($prefix !== '' ? $prefix : $fallback).$suffixString;

            if (! isset($taken[$candidate])) {
                return $candidate;
            }

            $suffix++;
        }
    }

    /**
     * Get the validation rules for the explicit slug regeneration confirmation flag.
     *
     * @return array<string, array<int, string>>
     */
    protected function slugRegenerationRules(): array
    {
        return [
            'regenerate_slug' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Resolve the slug for a create or update request without changing an existing slug silently.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function resolveSlugForRequest(
        string $modelClass,
        string $title,
        ?Model $existing = null,
        bool $confirmRegeneration = false,
        string $column = 'slug',
        int $maxLength = 191,
        string $fallback = 'artikel',
    ): string {
        if ($existing !== null && ! $confirmRegeneration) {
            $currentSlug = $existing->getAttribute($column);

            if (is_string($currentSlug) && trim($currentSlug) !== '') {
                return Str::lower(trim($currentSlug));
            }
        }

        return static::generateUniqueSlugFor(
            modelClass: $modelClass,
            title: $title,
            ignoreId: $existing?->getKey(),
            column: $column,
            maxLength: $maxLength,
            fallback: $fallback,
        );
    }
}
