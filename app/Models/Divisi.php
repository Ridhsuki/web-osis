<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama_divisi
 * @property int $urutan
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Anggota> $anggota
 */
#[Table('divisi')]
#[Fillable(['nama_divisi', 'urutan'])]
class Divisi extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
        ];
    }

    /**
     * Trim leading and trailing whitespace from the division name.
     *
     * @return Attribute<string, string>
     */
    protected function namaDivisi(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => trim($value),
        );
    }

    /**
     * Get the members belonging to this division.
     *
     * @return HasMany<Anggota, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(Anggota::class, 'divisi_id');
    }
}
