<?php

namespace App\Models;

use App\Concerns\ManagesImageFiles;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\GalleryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $image_path
 * @property string $description
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $image_url
 */
#[Fillable(['title', 'image_path', 'description'])]
class GalleryItem extends Model
{
    /** @use HasFactory<GalleryItemFactory> */
    use HasFactory, ManagesImageFiles;

    public const int MAX_TITLE_LENGTH = 255;

    public const int MAX_DESCRIPTION_LENGTH = 5000;

    /**
     * Get the database column storing the gallery image path.
     */
    public function imagePathColumn(): string
    {
        return 'image_path';
    }

    /**
     * Get the public disk media directory for gallery items.
     */
    public static function mediaDirectory(): MediaDirectory
    {
        return MediaDirectory::Gallery;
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
