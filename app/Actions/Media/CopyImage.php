<?php

namespace App\Actions\Media;

use App\Enums\MediaDirectory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class CopyImage
{
    public function __construct(private readonly DeleteImage $deleteImage) {}

    /**
     * Copy a managed image into a new, independently named file on the public disk.
     *
     * The copy never reuses the source path so deleting either record can only
     * remove its own file. The extension is detected from the actual bytes.
     */
    public function handle(
        string $sourcePath,
        MediaDirectory $targetDirectory,
        ?MediaDirectory $sourceDirectory = null,
    ): string {
        $managedSourcePath = MediaDirectory::normalizeManagedPath($sourcePath);

        if ($managedSourcePath === null) {
            throw new InvalidArgumentException('Source image path is not a managed media path.');
        }

        if ($sourceDirectory !== null
            && ! str_starts_with($managedSourcePath, $sourceDirectory->directory().'/')) {
            throw new InvalidArgumentException('Source image path is outside the expected media directory.');
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($managedSourcePath)) {
            throw new InvalidArgumentException('Source image file is missing from the public disk.');
        }

        $extension = $this->detectExtension($disk->path($managedSourcePath));
        $targetPath = $targetDirectory->directory().'/'.Str::uuid()->toString().'.'.$extension;

        if (! $disk->copy($managedSourcePath, $targetPath)) {
            throw new RuntimeException('Unable to copy the source image on the public disk.');
        }

        if (app()->bound('db.transactions')) {
            DB::afterRollBack(fn (): bool => $this->deleteImage->handle($targetPath));
        }

        return $targetPath;
    }

    /**
     * Detect the canonical file extension from actual binary image content.
     */
    private function detectExtension(string $absolutePath): string
    {
        $imageInfo = @getimagesize($absolutePath);

        if ($imageInfo === false) {
            throw new InvalidArgumentException('Source file is not a supported raster image.');
        }

        return match ($imageInfo['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Unsupported image MIME type: '.$imageInfo['mime']),
        };
    }
}
