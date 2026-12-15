<?php

namespace App\Concerns;

use App\Models\GalleryItem;
use App\Rules\ImageUploadRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Dimensions;

trait GalleryItemValidationRules
{
    /**
     * Normalize gallery item text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedGalleryItemInputs(): array
    {
        $updates = [];

        foreach (['title', 'description'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used to validate gallery item create and update requests.
     *
     * Every gallery item must keep a managed image, so the upload is only
     * optional when the item already stores a valid image path.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|string>>
     */
    protected function galleryItemRules(bool $imageRequired = true): array
    {
        return [
            'title' => ['required', 'string', 'max:'.GalleryItem::MAX_TITLE_LENGTH],
            'description' => ['required', 'string', 'max:'.GalleryItem::MAX_DESCRIPTION_LENGTH],
            'image_path' => $imageRequired
                ? ImageUploadRules::required()
                : ImageUploadRules::optional(),
        ];
    }

    /**
     * Get the Indonesian validation attribute labels for gallery item fields.
     *
     * @return array<string, string>
     */
    protected function galleryItemAttributes(): array
    {
        return [
            'title' => 'judul foto',
            'description' => 'keterangan foto',
            'image_path' => 'foto galeri',
        ];
    }
}
