<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $divisi_id
 * @property string $nama
 * @property JenisKelamin $jenis_kelamin
 * @property string|null $foto
 * @property string $visi_misi
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Divisi $divisi
 */
#[Table('anggota')]
#[Fillable(['divisi_id', 'nama', 'jenis_kelamin', 'foto', 'visi_misi'])]
class Anggota extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'divisi_id' => 'integer',
            'jenis_kelamin' => JenisKelamin::class,
        ];
    }

    /**
     * Get the division this member belongs to.
     *
     * @return BelongsTo<Divisi, $this>
     */
    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id');
    }
}
