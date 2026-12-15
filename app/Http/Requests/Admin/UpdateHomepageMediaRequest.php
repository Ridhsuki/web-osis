<?php

namespace App\Http\Requests\Admin;

use App\Concerns\HomepageMediaValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

class UpdateHomepageMediaRequest extends FormRequest
{
    use HomepageMediaValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Update requests keep the stored image when no new upload or gallery image is supplied.
     */
    protected function requiresImageSource(): bool
    {
        return false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $updates = $this->normalizedHomepageMediaInputs();

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|Enum|Exists|string>>
     */
    public function rules(): array
    {
        return $this->homepageMediaRules();
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->homepageMediaAttributes();
    }
}
