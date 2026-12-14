<?php

namespace App\Models;

use App\Concerns\ManagesImageFiles;
use App\Enums\Gender;
use App\Enums\MediaDirectory;
use Carbon\CarbonImmutable;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $division_id
 * @property string $name
 * @property Gender $gender
 * @property string|null $photo_path
 * @property string $vision_mission
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $photo_url
 * @property-read Division $division
 */
#[Fillable(['division_id', 'name', 'gender', 'photo_path', 'vision_mission'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, ManagesImageFiles;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'division_id' => 'integer',
            'gender' => Gender::class,
        ];
    }

    /**
     * Get the division this member belongs to.
     *
     * @return BelongsTo<Division, $this>
     */
    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * Get the database column storing the member photo path.
     */
    public function imagePathColumn(): string
    {
        return 'photo_path';
    }

    /**
     * Get the public disk media directory for members.
     */
    public static function mediaDirectory(): MediaDirectory
    {
        return MediaDirectory::Members;
    }

    /**
     * Get the public photo URL or local placeholder fallback.
     *
     * @return Attribute<string, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->resolveImageUrl());
    }
}
