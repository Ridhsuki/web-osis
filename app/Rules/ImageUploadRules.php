<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;

class ImageUploadRules
{
    /**
     * Allowed image extensions for uploaded media.
     *
     * @var list<string>
     */
    public const array ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Allowed MIME types for uploaded media.
     *
     * @var list<string>
     */
    public const array ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public const int MAX_SIZE_KILOBYTES = 5120;

    public const int MAX_DIMENSION_PIXELS = 8192;

    /**
     * Get the validation rules for a required uploaded image.
     *
     * @return array<int, ValidationRule|Dimensions|string>
     */
    public static function required(?Dimensions $dimensions = null): array
    {
        return self::rules(required: true, dimensions: $dimensions);
    }

    /**
     * Get the validation rules for an optional uploaded image.
     *
     * @return array<int, ValidationRule|Dimensions|string>
     */
    public static function optional(?Dimensions $dimensions = null): array
    {
        return self::rules(required: false, dimensions: $dimensions);
    }

    /**
     * Build the reusable FormRequest validation rule set for uploaded images.
     *
     * @return array<int, ValidationRule|Dimensions|string>
     */
    public static function rules(bool $required = false, ?Dimensions $dimensions = null): array
    {
        return [
            'bail',
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:'.implode(',', self::ALLOWED_EXTENSIONS),
            'mimetypes:'.implode(',', self::ALLOWED_MIME_TYPES),
            'extensions:'.implode(',', self::ALLOWED_EXTENSIONS),
            'max:'.self::MAX_SIZE_KILOBYTES,
            $dimensions ?? Rule::dimensions()
                ->minWidth(1)
                ->minHeight(1)
                ->maxWidth(self::MAX_DIMENSION_PIXELS)
                ->maxHeight(self::MAX_DIMENSION_PIXELS),
        ];
    }
}
