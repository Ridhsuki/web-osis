<?php

namespace App\Models;

use App\Enums\HomepagePosition;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property HomepagePosition $position
 * @property string $image_path
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, HomepageSlot> $slots
 */
#[Fillable(['title', 'position', 'image_path'])]
class HomepageMedia extends Model
{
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
}
