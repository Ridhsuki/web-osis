<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueSlug;
use App\Concerns\ManagesImageFiles;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\NewsArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string $content
 * @property string|null $image_path
 * @property CarbonImmutable $published_date
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $image_url
 */
#[Fillable(['title', 'slug', 'content', 'image_path', 'published_date'])]
class NewsArticle extends Model
{
    /** @use HasFactory<NewsArticleFactory> */
    use GeneratesUniqueSlug, HasFactory, ManagesImageFiles;

    public const int MAX_TITLE_LENGTH = 255;

    public const int MAX_CONTENT_LENGTH = 50000;

    /**
     * Automatically generate a unique slug on create when no explicit slug was provided.
     */
    protected static function booted(): void
    {
        static::creating(function (self $article): void {
            $slug = $article->getAttribute('slug');

            if (! is_string($slug) || trim($slug) === '') {
                $article->setAttribute('slug', static::generateUniqueSlugFor(
                    modelClass: static::class,
                    title: (string) $article->getAttribute('title'),
                ));
            }
        });
    }

    /**
     * Explicitly regenerate a unique slug from the given or current title.
     */
    public function regenerateSlug(?string $title = null): static
    {
        $sourceTitle = $title ?? (string) $this->getAttribute('title');

        $this->setAttribute('slug', static::generateUniqueSlugFor(
            modelClass: static::class,
            title: $sourceTitle,
            ignoreId: $this->exists ? $this->getKey() : null,
        ));

        return $this;
    }

    /**
     * Use the unique slug as the default route key for model binding.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Limit the query to articles whose publication date is today or earlier.
     *
     * @param  Builder<NewsArticle>  $query
     * @return Builder<NewsArticle>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereDate('published_date', '<=', CarbonImmutable::today()->toDateString());
    }

    /**
     * Determine whether the article is publicly published as of today.
     */
    public function isPublished(): bool
    {
        return $this->published_date->toDateString() <= CarbonImmutable::today()->toDateString();
    }

    /**
     * Retrieve the model for a bound route value using normalized slug matching.
     *
     * @param  mixed  $value
     * @param  string|null  $field
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        if (($field ?? $this->getRouteKeyName()) === 'slug') {
            if (! is_string($value)) {
                return null;
            }

            $normalized = Str::lower(trim($value));

            if ($normalized === '') {
                return null;
            }

            $value = $normalized;
        }

        return parent::resolveRouteBinding($value, $field);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_date' => 'date',
        ];
    }

    /**
     * Normalize the slug to lowercase on assignment.
     *
     * @return Attribute<string, string>
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => Str::lower(trim($value)),
        );
    }

    /**
     * Get the database column storing the news article image path.
     */
    public function imagePathColumn(): string
    {
        return 'image_path';
    }

    /**
     * Get the public disk media directory for news articles.
     */
    public static function mediaDirectory(): MediaDirectory
    {
        return MediaDirectory::News;
    }

    /**
     * Get the public image URL or local placeholder fallback.
     *
     * @return Attribute<string, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->resolveImageUrl());
    }
}
