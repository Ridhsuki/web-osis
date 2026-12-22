<?php

namespace App\Actions\Media;

use GdImage;
use Illuminate\Http\UploadedFile;
use Throwable;

class OptimizeImage
{
    private const int MAX_EDGE_PIXELS = 1920;

    private const int JPEG_QUALITY = 82;

    private const int WEBP_QUALITY = 82;

    private const int PNG_COMPRESSION_LEVEL = 9;

    /**
     * Resize oversized raster images and recompress them when GD is available.
     *
     * Returns null when the upload should be stored unchanged, including when
     * GD is unavailable, memory is insufficient, or image processing fails.
     */
    public function handle(UploadedFile $file, string $extension): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        $sourcePath = $file->getRealPath();

        if ($sourcePath === false) {
            return null;
        }

        try {
            $dimensions = @getimagesize($sourcePath);

            if ($dimensions === false) {
                return null;
            }

            [$width, $height] = $dimensions;

            if (! $this->hasEnoughMemory($width, $height)) {
                return null;
            }

            $image = $this->loadImage($sourcePath, $extension);

            if (! $image instanceof GdImage) {
                return null;
            }

            try {
                if ($extension === 'jpg') {
                    $image = $this->normalizeJpegOrientation($image, $sourcePath);
                }

                if ($extension === 'png') {
                    if (! imageistruecolor($image)) {
                        imagepalettetotruecolor($image);
                    }

                    imagealphablending($image, false);
                    imagesavealpha($image, true);
                } elseif ($extension === 'webp') {
                    imagealphablending($image, false);
                    imagesavealpha($image, true);
                }

                $resized = $this->resizeWithinLimit($image, $extension);

                if ($resized === null) {
                    return null;
                }

                $image = $resized['image'];

                if ($extension === 'jpg') {
                    imageinterlace($image, true);
                }

                $encoded = $this->encodeImage($image, $extension);

                if ($encoded === null) {
                    return null;
                }

                if (! $resized['changed']) {
                    $originalSize = @filesize($sourcePath);

                    if (is_int($originalSize) && strlen($encoded) >= $originalSize) {
                        return null;
                    }
                }

                return $encoded;
            } finally {
                imagedestroy($image);
            }
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Decode the validated raster upload into a GD image resource.
     */
    private function loadImage(string $path, string $extension): ?GdImage
    {
        $image = match ($extension) {
            'jpg' => @imagecreatefromjpeg($path),
            'png' => @imagecreatefrompng($path),
            'webp' => @imagecreatefromwebp($path),
            default => false,
        };

        return $image instanceof GdImage ? $image : null;
    }

    /**
     * Apply EXIF orientation so re-encoding never rotates camera photos.
     */
    private function normalizeJpegOrientation(GdImage $image, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);

        if (! is_array($exif)) {
            return $image;
        }

        $orientation = (int) ($exif['Orientation'] ?? 1);

        return match ($orientation) {
            2 => $this->flipImage($image, IMG_FLIP_HORIZONTAL),
            3 => $this->rotateImage($image, 180),
            4 => $this->flipImage($image, IMG_FLIP_VERTICAL),
            5 => $this->flipImage($this->rotateImage($image, 270), IMG_FLIP_HORIZONTAL),
            6 => $this->rotateImage($image, 270),
            7 => $this->flipImage($this->rotateImage($image, 90), IMG_FLIP_HORIZONTAL),
            8 => $this->rotateImage($image, 90),
            default => $image,
        };
    }

    /**
     * Rotate a GD image counter-clockwise by the given angle.
     */
    private function rotateImage(GdImage $image, int $angle): GdImage
    {
        $rotated = @imagerotate($image, $angle, 0);

        if (! $rotated instanceof GdImage) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    /**
     * Flip a GD image in place.
     */
    private function flipImage(GdImage $image, int $mode): GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    /**
     * Downscale the image proportionally when its longest edge exceeds the limit.
     *
     * @return array{image: GdImage, changed: bool}|null
     */
    private function resizeWithinLimit(GdImage $image, string $extension): ?array
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $maxEdge = max($width, $height);
        $scale = $maxEdge > self::MAX_EDGE_PIXELS ? self::MAX_EDGE_PIXELS / $maxEdge : 1;
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));

        if ($targetWidth === $width && $targetHeight === $height) {
            return ['image' => $image, 'changed' => false];
        }

        $preserveAlpha = $extension === 'png' || $extension === 'webp';
        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! $canvas instanceof GdImage) {
            return null;
        }

        if ($preserveAlpha) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

            if ($transparent !== false) {
                imagefill($canvas, 0, 0, $transparent);
            }
        }

        imagecopyresampled(
            $canvas,
            $image,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $width,
            $height,
        );

        imagedestroy($image);

        return ['image' => $canvas, 'changed' => true];
    }

    /**
     * Encode the GD image back to its original supported raster format.
     */
    private function encodeImage(GdImage $image, string $extension): ?string
    {
        $bufferLevel = ob_get_level();
        ob_start();

        try {
            $success = match ($extension) {
                'jpg' => imagejpeg($image, null, self::JPEG_QUALITY),
                'png' => imagepng($image, null, self::PNG_COMPRESSION_LEVEL),
                'webp' => imagewebp($image, null, self::WEBP_QUALITY),
                default => false,
            };

            $contents = ob_get_clean();
        } catch (Throwable) {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }

            return null;
        }

        return $success === true && is_string($contents) && $contents !== ''
            ? $contents
            : null;
    }

    /**
     * Confirm the source and target GD images fit inside the PHP memory limit.
     */
    private function hasEnoughMemory(int $width, int $height): bool
    {
        $limit = $this->memoryLimitBytes();

        if ($limit === null) {
            return true;
        }

        $maxEdge = max($width, $height);
        $scale = $maxEdge > self::MAX_EDGE_PIXELS ? self::MAX_EDGE_PIXELS / $maxEdge : 1;
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $estimatedBytes = ($width * $height * 4)
            + ($targetWidth * $targetHeight * 4)
            + (16 * 1024 * 1024);

        return memory_get_usage(true) + $estimatedBytes <= $limit;
    }

    /**
     * Parse the configured PHP memory limit into bytes, or null when unlimited.
     */
    private function memoryLimitBytes(): ?int
    {
        $value = trim((string) ini_get('memory_limit'));

        if ($value === '' || $value === '-1') {
            return null;
        }

        $unit = strtolower(substr($value, -1));
        $numeric = (int) $value;

        return match ($unit) {
            'g' => $numeric * 1024 * 1024 * 1024,
            'm' => $numeric * 1024 * 1024,
            'k' => $numeric * 1024,
            default => (int) $value,
        };
    }
}
