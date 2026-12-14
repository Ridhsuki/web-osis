<?php

namespace App\Concerns;

use App\Enums\Gender;
use App\Models\Division;
use App\Rules\ImageUploadRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists;

trait MemberValidationRules
{
    /**
     * Normalize member text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedMemberInputs(): array
    {
        $updates = [];

        foreach (['name', 'vision_mission', 'division_id'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used to validate member create and update requests.
     *
     * @return array<string, array<int, ValidationRule|Dimensions|Enum|Exists|string>>
     */
    protected function memberRules(bool $allowPhotoRemoval = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'division_id' => ['required', 'integer', Rule::exists(Division::class, 'id')],
            'gender' => ['required', Rule::enum(Gender::class)],
            'vision_mission' => ['required', 'string', 'max:5000'],
            'photo_path' => ImageUploadRules::optional(),
        ];

        if ($allowPhotoRemoval) {
            $rules['remove_photo'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    /**
     * Get the Indonesian validation attribute labels for member fields.
     *
     * @return array<string, string>
     */
    protected function memberAttributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'division_id' => 'divisi',
            'gender' => 'jenis kelamin',
            'vision_mission' => 'visi & misi',
            'photo_path' => 'foto anggota',
            'remove_photo' => 'hapus foto',
        ];
    }
}
