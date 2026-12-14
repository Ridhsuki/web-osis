<?php

namespace App\Models;

use App\Enums\HomepagePosition;
use Carbon\CarbonImmutable;
use Database\Factories\HomepageSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property HomepagePosition $slot
 * @property int|null $homepage_media_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read HomepageMedia|null $homepageMedia
 */
#[Fillable(['slot', 'homepage_media_id'])]
class HomepageSlot extends Model
{
    /** @use HasFactory<HomepageSlotFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => HomepagePosition::class,
            'homepage_media_id' => 'integer',
        ];
    }

    /**
     * Get the media item currently assigned to this homepage slot.
     *
     * @return BelongsTo<HomepageMedia, $this>
     */
    public function homepageMedia(): BelongsTo
    {
        return $this->belongsTo(HomepageMedia::class);
    }
}
