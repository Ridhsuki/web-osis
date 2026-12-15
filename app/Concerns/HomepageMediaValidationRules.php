<?php

namespace App\Concerns;

use App\Enums\HomepagePosition;
use App\Enums\MediaDirectory;
use App\Models\GalleryItem;
use App\Models\HomepageMedia;
use App\Rules\ImageUploadRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

trait HomepageMediaValidationRules
{
    /**
     * Determine whether the current request must supply an image source.
     */
    abstract protected function requiresImageSource(): bool;

    /**
     * Normalize homepage media text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedHomepageMediaInputs(): array
    {
        $updates = [];

        foreach (['title', 'position'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used for homepage media create and update requests.
     *
     * Image sources may come only from a validated raster upload or a server-resolved
     * gallery item selection, never from a client-supplied path string or URL.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|Enum|Exists|string>>
     */
    protected function homepageMediaRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:'.HomepageMedia::MAX_TITLE_LENGTH],
            'position' => ['required', Rule::enum(HomepagePosition::class)],
            'image_path' => ImageUploadRules::optional(),
            'source_gallery_item_id' => ['nullable', 'integer', Rule::exists(GalleryItem::class, 'id')],
        ];
    }

    /**
     * Enforce mutually exclusive, usable image sources after base field validation runs.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $hasUpload = $this->file('image_path') instanceof UploadedFile;
            $galleryItemId = $this->input('source_gallery_item_id');
            $hasGallerySelection = is_string($galleryItemId) || is_int($galleryItemId)
                ? (string) $galleryItemId !== ''
                : false;

            if ($hasUpload && $hasGallerySelection) {
                $validator->errors()->add(
                    'source_gallery_item_id',
                    'Pilih salah satu sumber foto: unggah gambar baru atau pilih dari galeri, tidak keduanya.',
                );

                return;
            }

            if ($this->requiresImageSource()
                && ! $hasUpload
                && ! $hasGallerySelection
                && ! $validator->errors()->has('image_path')) {
                $validator->errors()->add(
                    'image_path',
                    'Pilih sumber foto beranda dengan mengunggah gambar baru atau memilih foto galeri.',
                );

                return;
            }

            if (! $hasGallerySelection
                || $validator->errors()->has('source_gallery_item_id')
                || ! is_numeric((string) $galleryItemId)) {
                return;
            }

            $galleryItem = GalleryItem::query()->find((int) $galleryItemId);
            $imagePath = $galleryItem?->image_path;
            $managedPath = MediaDirectory::normalizeManagedPath(is_string($imagePath) ? $imagePath : null);

            if ($managedPath === null
                || ! str_starts_with($managedPath, MediaDirectory::Gallery->directory().'/')
                || ! Storage::disk('public')->exists($managedPath)) {
                $validator->errors()->add(
                    'source_gallery_item_id',
                    'Foto galeri yang dipilih tidak tersedia atau berkas gambarnya hilang.',
                );
            }
        });
    }

    /**
     * Get the Indonesian validation attribute labels for homepage media fields.
     *
     * @return array<string, string>
     */
    protected function homepageMediaAttributes(): array
    {
        return [
            'title' => 'judul foto beranda',
            'position' => 'target posisi foto',
            'image_path' => 'foto beranda',
            'source_gallery_item_id' => 'foto galeri',
        ];
    }
}
