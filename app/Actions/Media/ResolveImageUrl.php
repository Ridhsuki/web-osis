<?php

namespace App\Actions\Media;

use App\Enums\MediaDirectory;
use Illuminate\Support\Facades\Storage;

class ResolveImageUrl
{
    public const string PLACEHOLDER_PATH = 'images/image-placeholder.svg';

    /**
     * Resolve a stored relative media path to a public disk URL, or fall back to the local placeholder.
     */
    public function handle(?string $path): string
    {
        $managedPath = MediaDirectory::normalizeManagedPath($path);

        if ($managedPath === null) {
            return $this->placeholderUrl();
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($managedPath)) {
            return $this->placeholderUrl();
        }

        return $disk->url($managedPath);
    }

    /**
     * Get the local placeholder image URL used when media is absent or missing.
     */
    public function placeholderUrl(): string
    {
        return asset(self::PLACEHOLDER_PATH);
    }
}
