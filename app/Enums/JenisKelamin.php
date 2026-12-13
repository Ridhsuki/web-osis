<?php

namespace App\Enums;

enum JenisKelamin: string
{
    case Ikhwan = 'ikhwan';
    case Akhwat = 'akhwat';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Ikhwan => 'Ikhwan',
            self::Akhwat => 'Akhwat',
        };
    }
}
