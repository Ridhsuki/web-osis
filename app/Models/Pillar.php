<?php

namespace App\Models;

use App\Concerns\ManagesImageFiles;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\PillarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property string|null $avatar_path
 * @property int $sort_order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $avatar_url
 */
#[Fillable(['title', 'description', 'avatar_path', 'sort_order'])]
class Pillar extends Model
{
    /** @use HasFactory<PillarFactory> */
    use HasFactory, ManagesImageFiles;

    public const int MAX_TITLE_LENGTH = 191;

    public const int MAX_DESCRIPTION_LENGTH = 5000;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the database column storing the pillar avatar path.
     */
    public function imagePathColumn(): string
    {
        return 'avatar_path';
    }

    /**
     * Get the public disk media directory for pillars.
     */
    public static function mediaDirectory(): MediaDirectory
    {
        return MediaDirectory::Pillars;
    }

    /**
     * Get the public avatar URL or local placeholder fallback.
     *
     * @return Attribute<string, never>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->resolveImageUrl());
    }
}
