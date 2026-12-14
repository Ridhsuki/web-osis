<?php

namespace App\Rules;

use App\Enums\TransactionType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class FinanceCategory implements ValidationRule
{
    /**
     * @param  mixed  $transactionType  The selected transaction type value, enum case, or raw input.
     */
    public function __construct(private readonly mixed $transactionType) {}

    /**
     * Validate that the category belongs to the approved list for the selected transaction type.
     *
     * Unknown categories, categories from the other transaction type, and invalid
     * transaction types all fail validation. Categories come from config/osis.php.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $transactionType = $this->resolveTransactionType();

        if (! $transactionType instanceof TransactionType) {
            $fail('osis.finance.invalid_transaction_type')->translate();

            return;
        }

        if (! is_string($value) || ! in_array($value, $transactionType->categories(), true)) {
            $fail('osis.finance.invalid_category')->translate();
        }
    }

    /**
     * Resolve the selected transaction type from the constructor input.
     */
    private function resolveTransactionType(): ?TransactionType
    {
        if ($this->transactionType instanceof TransactionType) {
            return $this->transactionType;
        }

        return is_string($this->transactionType)
            ? TransactionType::tryFrom($this->transactionType)
            : null;
    }
}
