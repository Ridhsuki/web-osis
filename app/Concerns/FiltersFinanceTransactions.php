<?php

namespace App\Concerns;

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;
use Illuminate\Database\Eloquent\Builder;

trait FiltersFinanceTransactions
{
    private const int FINANCE_SEARCH_MAX_LENGTH = 100;

    private const string FINANCE_LIKE_ESCAPE_CHARACTER = '!';

    /**
     * Normalize an incoming transaction type query value into a valid enum case.
     */
    protected function normalizedTransactionType(mixed $value): ?TransactionType
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return TransactionType::tryFrom($trimmed);
    }

    /**
     * Normalize an incoming search term, trimming and capping its length.
     */
    protected function normalizedFinanceSearch(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        return mb_substr($trimmed, 0, self::FINANCE_SEARCH_MAX_LENGTH);
    }

    /**
     * Apply the normalized transaction type and search filters to a transaction query.
     *
     * @param  Builder<FinanceTransaction>  $query
     * @return Builder<FinanceTransaction>
     */
    protected function applyFinanceFilters(
        Builder $query,
        ?TransactionType $transactionType,
        ?string $search,
    ): Builder {
        return $query
            ->when(
                $transactionType !== null,
                fn (Builder $builder): Builder => $builder->where(
                    'finance_transactions.transaction_type',
                    $transactionType->value,
                ),
            )
            ->when(
                $search !== null,
                function (Builder $builder) use ($search): void {
                    $this->applyFinanceSearch($builder, $search);
                },
            );
    }

    /**
     * Apply the grouped description and category search conditions.
     *
     * @param  Builder<FinanceTransaction>  $query
     */
    protected function applyFinanceSearch(Builder $query, string $search): void
    {
        $term = '%'.$this->escapeFinanceLike(mb_strtolower($search, 'UTF-8')).'%';
        $escape = self::FINANCE_LIKE_ESCAPE_CHARACTER;

        $query->where(function (Builder $query) use ($term, $escape): void {
            $query->whereRaw("LOWER(finance_transactions.description) LIKE ? ESCAPE '{$escape}'", [$term])
                ->orWhereRaw("LOWER(finance_transactions.category) LIKE ? ESCAPE '{$escape}'", [$term]);
        });
    }

    /**
     * Escape user wildcards so LIKE treats them as literal characters.
     */
    private function escapeFinanceLike(string $value): string
    {
        return str_replace(
            [self::FINANCE_LIKE_ESCAPE_CHARACTER, '%', '_'],
            [
                self::FINANCE_LIKE_ESCAPE_CHARACTER.self::FINANCE_LIKE_ESCAPE_CHARACTER,
                self::FINANCE_LIKE_ESCAPE_CHARACTER.'%',
                self::FINANCE_LIKE_ESCAPE_CHARACTER.'_',
            ],
            $value,
        );
    }
}
