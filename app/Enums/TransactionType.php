<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';

    /**
     * Get the human-readable Indonesian label.
     */
    public function label(): string
    {
        return match ($this) {
            self::Income => 'Pemasukan',
            self::Expense => 'Pengeluaran',
        };
    }

    /**
     * Get the approved category names for this transaction type.
     *
     * Categories live in config/osis.php so validation, forms, factories, and
     * seeders all read the same source of truth.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        $categories = config('osis.finance.categories.'.$this->value);

        if (! is_array($categories)) {
            return [];
        }

        $approved = [];

        foreach ($categories as $category) {
            if (is_string($category)) {
                $approved[] = $category;
            }
        }

        return $approved;
    }
}
