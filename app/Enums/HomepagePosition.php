<?php

namespace App\Enums;

enum HomepagePosition: string
{
    case Hero = 'hero';
    case Banner = 'banner';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Hero => 'Hero Utama',
            self::Banner => 'Banner Pengenalan',
        };
    }
}
