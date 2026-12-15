<?php

namespace App\Concerns;

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;
use App\Rules\FinanceCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

trait FinanceTransactionValidationRules
{
    /**
     * Normalize finance transaction text inputs before validation.
     *
     * @return array<string, mixed>
     */
    protected function normalizedFinanceTransactionInputs(): array
    {
        $updates = [];

        foreach (['transaction_date', 'transaction_type', 'category', 'description', 'amount'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $updates[$field] = trim($value);
            }
        }

        return $updates;
    }

    /**
     * Get the validation rules used to validate finance transaction create and update requests.
     *
     * @return array<string, array<int, ValidationRule|Enum|Closure|string>>
     */
    protected function financeTransactionRules(): array
    {
        return [
            'transaction_date' => ['bail', 'required', 'date', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'transaction_type' => ['required', Rule::enum(TransactionType::class)],
            'category' => ['required', 'string', new FinanceCategory($this->input('transaction_type'))],
            'description' => ['required', 'string', 'max:'.FinanceTransaction::MAX_DESCRIPTION_LENGTH],
            'amount' => [
                'bail',
                'required',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_bool($value)) {
                        $fail('validation.integer')->translate(['attribute' => 'nominal']);

                        return;
                    }

                    if (is_string($value) && preg_match('/^-?\d+$/', $value) !== 1) {
                        $fail('validation.integer')->translate(['attribute' => 'nominal']);
                    }
                },
                'integer',
                'min:1',
                'max:'.FinanceTransaction::MAX_AMOUNT,
            ],
        ];
    }

    /**
     * Get the Indonesian validation attribute labels for finance transaction fields.
     *
     * @return array<string, string>
     */
    protected function financeTransactionAttributes(): array
    {
        return [
            'transaction_date' => 'tanggal transaksi',
            'transaction_type' => 'jenis transaksi',
            'category' => 'kategori',
            'description' => 'keterangan',
            'amount' => 'nominal',
        ];
    }
}
