<?php

namespace App\Models;

use App\Concerns\ManagesImageFiles;
use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\HomepageMediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property HomepagePosition $position
 * @property string $image_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $image_url
 * @property-read Collection<int, HomepageSlot> $slots
 */
#[Fillable(['title', 'position', 'image_path'])]
class HomepageMedia extends Model
{
    /** @use HasFactory<HomepageMediaFactory> */
    use HasFactory, ManagesImageFiles;

    public const int MAX_TITLE_LENGTH = 255;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => HomepagePosition::class,
        ];
    }

    /**
     * Get the homepage slots referencing this media item.
     *
     * @return HasMany<HomepageSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(HomepageSlot::class);
    }

    /**
     * Get the database column storing the homepage media image path.
     */
    public function imagePathColumn(): string
    {
        return 'image_path';
    }

    /**
     * Get the public disk media directory for homepage media.
     */
    public static function mediaDirectory(): MediaDirectory
    {
        return MediaDirectory::Homepage;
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
