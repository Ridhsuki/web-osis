<?php

namespace App\Concerns;

use App\Models\Division;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

trait DivisionValidationRules
{
    /**
     * Get the validation rules used to validate division create and update requests.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    protected function divisionRules(?int $divisionId = null): array
    {
        return [
            'name' => $this->divisionNameRules($divisionId),
            'sort_order' => $this->divisionSortOrderRules(),
        ];
    }

    /**
     * Get the validation rules used to validate division names.
     *
     * @return array<int, ValidationRule|Closure|string>
     */
    protected function divisionNameRules(?int $divisionId = null): array
    {
        return [
            'required',
            'string',
            'max:191',
            function (string $attribute, mixed $value, Closure $fail) use ($divisionId): void {
                if (! is_string($value)) {
                    return;
                }

                $query = Division::query()->where('name_key', Division::normalizeNameKey($value));

                if ($divisionId !== null) {
                    $query->whereKeyNot($divisionId);
                }

                if ($query->exists()) {
                    $fail(__('validation.unique', ['attribute' => 'nama divisi']));
                }
            },
        ];
    }

    /**
     * Get the validation rules used to validate division display order.
     *
     * @return array<int, ValidationRule|string>
     */
    protected function divisionSortOrderRules(): array
    {
        return ['required', 'integer', 'min:1', 'max:4294967295'];
    }

    /**
     * Get the Indonesian validation attribute labels for division fields.
     *
     * @return array<string, string>
     */
    protected function divisionAttributes(): array
    {
        return [
            'name' => 'nama divisi',
            'sort_order' => 'urutan tampilan',
        ];
    }
}
