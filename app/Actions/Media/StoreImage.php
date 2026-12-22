<?php

namespace App\Actions\Media;

use App\Enums\MediaDirectory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class StoreImage
{
    private const int MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private readonly DeleteImage $deleteImage,
        private readonly OptimizeImage $optimizeImage,
    ) {}

    /**
     * Store a validated raster image on the public disk under osis/{entity}/{uuid}.{ext}.
     */
    public function handle(UploadedFile $file, MediaDirectory $directory): string
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Uploaded image file is not valid.');
        }

        if ($file->getSize() > self::MAX_FILE_SIZE_BYTES) {
            throw new InvalidArgumentException('Uploaded image exceeds the 5 MB size limit.');
        }

        $extension = $this->detectExtension($file);
        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $directory->directory().'/'.$filename;
        $optimizedContents = $this->optimizeImage->handle($file, $extension);

        if ($optimizedContents !== null) {
            if (! Storage::disk('public')->put($storedPath, $optimizedContents)) {
                throw new RuntimeException('Unable to store uploaded image on the public disk.');
            }
        } else {
            $stored = Storage::disk('public')->putFileAs($directory->directory(), $file, $filename);

            if (! is_string($stored) || $stored === '') {
                throw new RuntimeException('Unable to store uploaded image on the public disk.');
            }

            $storedPath = $stored;
        }

        if (app()->bound('db.transactions')) {
            DB::afterRollBack(fn (): bool => $this->deleteImage->handle($storedPath));
        }

        return $storedPath;
    }

    /**
     * Detect the canonical file extension from actual binary image content.
     */
    private function detectExtension(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();

        if ($realPath === false) {
            throw new InvalidArgumentException('Uploaded image temporary path is unavailable.');
        }

        $imageInfo = @getimagesize($realPath);

        if ($imageInfo === false) {
            throw new InvalidArgumentException('Uploaded file is not a supported raster image.');
        }

        return match ($imageInfo['mime']) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new InvalidArgumentException('Unsupported image MIME type: '.$imageInfo['mime']),
        };
    }
}
