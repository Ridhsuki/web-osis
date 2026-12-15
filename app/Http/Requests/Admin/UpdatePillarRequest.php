<?php

namespace App\Http\Requests\Admin;

use App\Concerns\PillarValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Exists;

class UpdatePillarRequest extends FormRequest
{
    use PillarValidationRules;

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
        $updates = $this->normalizedPillarInputs();

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The icon is optional because the stored avatar is retained whenever no
     * upload or member photo selection is submitted.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|Exists|string>>
     */
    public function rules(): array
    {
        return $this->pillarRules();
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->pillarAttributes();
    }
}
