<?php

namespace App\Enums;

enum JenisTransaksi: string
{
    case Pemasukan = 'pemasukan';
    case Pengeluaran = 'pengeluaran';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pemasukan => 'Pemasukan',
            self::Pengeluaran => 'Pengeluaran',
        };
    }
}
