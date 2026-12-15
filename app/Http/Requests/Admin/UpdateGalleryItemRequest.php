<?php

namespace App\Http\Requests\Admin;

use App\Concerns\GalleryItemValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Dimensions;

class UpdateGalleryItemRequest extends FormRequest
{
    use GalleryItemValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $updates = $this->normalizedGalleryItemInputs();

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * A replacement upload is optional because the stored image is retained
     * whenever no new file is submitted.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|string>>
     */
    public function rules(): array
    {
        return $this->galleryItemRules(imageRequired: false);
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->galleryItemAttributes();
    }
}
