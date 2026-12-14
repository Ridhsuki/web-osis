<?php

use App\Actions\Finance\FinanceSummary;
use App\Models\FinanceTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Create an income transaction with a fixed whole Rupiah amount.
 */
function financeIncomeTransaction(int $amount): FinanceTransaction
{
    return FinanceTransaction::factory()->income()->create(['amount' => $amount]);
}

/**
 * Create an expense transaction with a fixed whole Rupiah amount.
 */
function financeExpenseTransaction(int $amount): FinanceTransaction
{
    return FinanceTransaction::factory()->expense()->create(['amount' => $amount]);
}

it('returns zero totals for an empty ledger', function () {
    expect(app(FinanceSummary::class)->handle())->toBe([
        'income' => 0,
        'expense' => 0,
        'balance' => 0,
        'is_negative' => false,
    ]);
});

it('sums income and expense totals with a correct balance', function () {
    financeIncomeTransaction(3_500_000);
    financeIncomeTransaction(1_450_000);
    financeExpenseTransaction(1_150_000);
    financeExpenseTransaction(425_000);

    expect(app(FinanceSummary::class)->handle())->toBe([
        'income' => 4_950_000,
        'expense' => 1_575_000,
        'balance' => 3_375_000,
        'is_negative' => false,
    ]);
});

it('handles income-only data', function () {
    financeIncomeTransaction(2_000_000);
    financeIncomeTransaction(750_000);

    expect(app(FinanceSummary::class)->handle())->toBe([
        'income' => 2_750_000,
        'expense' => 0,
        'balance' => 2_750_000,
        'is_negative' => false,
    ]);
});

it('handles expense-only data with a negative balance', function () {
    financeExpenseTransaction(900_000);
    financeExpenseTransaction(250_000);

    expect(app(FinanceSummary::class)->handle())->toBe([
        'income' => 0,
        'expense' => 1_150_000,
        'balance' => -1_150_000,
        'is_negative' => true,
    ]);
});

it('preserves a negative balance instead of clamping it to zero', function () {
    financeIncomeTransaction(200_000);
    financeExpenseTransaction(500_000);

    $summary = app(FinanceSummary::class)->handle();

    expect($summary['balance'])->toBe(-300_000)
        ->and($summary['is_negative'])->toBeTrue();
});

it('marks a zero balance as not negative', function () {
    financeIncomeTransaction(500_000);
    financeExpenseTransaction(500_000);

    $summary = app(FinanceSummary::class)->handle();

    expect($summary['balance'])->toBe(0)
        ->and($summary['is_negative'])->toBeFalse();
});

it('returns whole Rupiah values as integers', function () {
    financeIncomeTransaction(1_000_001);
    financeExpenseTransaction(500_003);

    $summary = app(FinanceSummary::class)->handle();

    expect($summary['income'])->toBeInt()
        ->and($summary['expense'])->toBeInt()
        ->and($summary['balance'])->toBeInt()
        ->and($summary['balance'])->toBe(499_998);
});

it('computes totals with a single SQL aggregate query', function () {
    financeIncomeTransaction(1_000_000);
    financeExpenseTransaction(250_000);

    DB::enableQueryLog();

    try {
        app(FinanceSummary::class)->handle();
        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    expect($queries)->toHaveCount(1)
        ->and($queries[0]['query'])->toContain('finance_transactions')
        ->and(strtolower($queries[0]['query']))->toContain('sum(');
});
