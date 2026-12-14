<?php

namespace App\Enums;

enum MediaDirectory: string
{
    case Members = 'members';
    case News = 'news';
    case Gallery = 'gallery';
    case Pillars = 'pillars';
    case Homepage = 'homepage';

    /**
     * Get the relative storage directory path on the public disk.
     */
    public function directory(): string
    {
        return 'osis/'.$this->value;
    }

    /**
     * Validate and normalize a stored relative media path within managed OSIS directories.
     */
    public static function normalizeManagedPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim($path);

        if ($trimmed === '') {
            return null;
        }

        $allowedDirectories = implode('|', array_map(
            static fn (self $directory): string => preg_quote($directory->value, '/'),
            self::cases(),
        ));

        $pattern = '/^osis\/(?:'.$allowedDirectories.')\/(?!\.\.?$)[A-Za-z0-9._-]+$/';

        if (preg_match($pattern, $trimmed) !== 1) {
            return null;
        }

        return $trimmed;
    }
}
