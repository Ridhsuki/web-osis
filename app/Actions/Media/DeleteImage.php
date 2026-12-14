<?php

namespace App\Actions\Media;

use App\Enums\MediaDirectory;
use Illuminate\Support\Facades\Storage;

class DeleteImage
{
    /**
     * Delete a managed image from the public disk when present.
     */
    public function handle(?string $path): bool
    {
        $managedPath = MediaDirectory::normalizeManagedPath($path);

        if ($managedPath === null) {
            return false;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($managedPath)) {
            return false;
        }

        return $disk->delete($managedPath);
    }
}
