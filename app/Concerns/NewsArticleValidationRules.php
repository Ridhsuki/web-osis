<?php

namespace App\Concerns;

use App\Models\NewsArticle;
use App\Rules\ImageUploadRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Dimensions;

trait NewsArticleValidationRules
{
    use GeneratesUniqueSlug;

    /**
     * Normalize news article text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedNewsArticleInputs(): array
    {
        $updates = [];

        foreach (['title', 'content', 'published_date'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used to validate news article create and update requests.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|string>>
     */
    protected function newsArticleRules(bool $allowSlugRegeneration = false): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:'.NewsArticle::MAX_TITLE_LENGTH],
            'published_date' => ['bail', 'required', 'date', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'content' => ['required', 'string', 'max:'.NewsArticle::MAX_CONTENT_LENGTH],
            'image_path' => ImageUploadRules::optional(),
        ];

        if ($allowSlugRegeneration) {
            return [
                ...$rules,
                ...$this->slugRegenerationRules(),
            ];
        }

        return $rules;
    }

    /**
     * Resolve the article slug without silently altering an existing slug.
     */
    public function resolveArticleSlug(?NewsArticle $existing = null): string
    {
        return $this->resolveSlugForRequest(
            modelClass: NewsArticle::class,
            title: (string) $this->validated('title'),
            existing: $existing,
            confirmRegeneration: $existing !== null && $this->boolean('regenerate_slug'),
        );
    }

    /**
     * Get the Indonesian validation attribute labels for news article fields.
     *
     * @return array<string, string>
     */
    protected function newsArticleAttributes(): array
    {
        return [
            'title' => 'judul berita',
            'published_date' => 'tanggal publikasi',
            'content' => 'isi artikel',
            'image_path' => 'gambar sampul',
            'regenerate_slug' => 'pembaruan slug',
        ];
    }
}
