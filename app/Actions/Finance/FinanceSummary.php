<?php

namespace App\Actions\Finance;

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;

class FinanceSummary
{
    /**
     * Calculate income, expense, and the signed balance in a single aggregate query.
     *
     * Totals are summed in SQL with portable CASE expressions, so the action never
     * loads transaction rows into PHP. An empty ledger returns zeroes, and a
     * negative balance stays negative. `is_negative` is the presentation contract
     * for the future Dana OSIS admin cards, which render negative balances in rose.
     *
     * @return array{income: int, expense: int, balance: int, is_negative: bool}
     */
    public function handle(): array
    {
        $totals = (array) FinanceTransaction::query()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN transaction_type = ? THEN amount ELSE 0 END), 0) AS income',
                [TransactionType::Income->value],
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN transaction_type = ? THEN amount ELSE 0 END), 0) AS expense',
                [TransactionType::Expense->value],
            )
            ->toBase()
            ->first();

        $income = (int) ($totals['income'] ?? 0);
        $expense = (int) ($totals['expense'] ?? 0);
        $balance = $income - $expense;

        return [
            'income' => $income,
            'expense' => $expense,
            'balance' => $balance,
            'is_negative' => $balance < 0,
        ];
    }
}
