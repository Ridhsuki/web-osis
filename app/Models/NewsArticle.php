<?php

namespace App\Models;

use App\Concerns\ManagesImageFiles;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\NewsArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
    use HasFactory, ManagesImageFiles;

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
