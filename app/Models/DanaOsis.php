<?php

namespace App\Models;

use App\Enums\JenisTransaksi;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonImmutable $tanggal
 * @property JenisTransaksi $jenis
 * @property string $kategori
 * @property string $keterangan
 * @property int $nominal
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('dana_osis')]
#[Fillable(['tanggal', 'jenis', 'kategori', 'keterangan', 'nominal'])]
class DanaOsis extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jenis' => JenisTransaksi::class,
            'nominal' => 'integer',
        ];
    }
}
