<?php

namespace App\Models;

use App\Enums\PosisiBeranda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property PosisiBeranda $slot
 * @property int|null $beranda_media_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read BerandaMedia|null $berandaMedia
 */
#[Table('beranda_slots')]
#[Fillable(['slot', 'beranda_media_id'])]
class BerandaSlot extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => PosisiBeranda::class,
            'beranda_media_id' => 'integer',
        ];
    }

    /**
     * Get the media item currently assigned to this homepage slot.
     *
     * @return BelongsTo<BerandaMedia, $this>
     */
    public function berandaMedia(): BelongsTo
    {
        return $this->belongsTo(BerandaMedia::class, 'beranda_media_id');
    }
}
