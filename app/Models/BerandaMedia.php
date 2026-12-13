<?php

namespace App\Models;

use App\Enums\PosisiBeranda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $judul
 * @property PosisiBeranda $posisi
 * @property string $foto
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, BerandaSlot> $slots
 */
#[Table('beranda_media')]
#[Fillable(['judul', 'posisi', 'foto'])]
class BerandaMedia extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posisi' => PosisiBeranda::class,
        ];
    }

    /**
     * Get the homepage slots referencing this media item.
     *
     * @return HasMany<BerandaSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(BerandaSlot::class, 'beranda_media_id');
    }
}
