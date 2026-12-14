<?php

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;
use App\Rules\FinanceCategory;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Run the finance category rule with the selected transaction type.
 *
 * @return array<string, array<int, string>>
 */
function financeCategoryErrors(mixed $category, mixed $transactionType): array
{
    return Validator::make(
        [
            'transaction_type' => $transactionType,
            'category' => $category,
        ],
        [
            'transaction_type' => ['required', Rule::enum(TransactionType::class)],
            'category' => ['required', 'string', new FinanceCategory($transactionType)],
        ],
    )->errors()->toArray();
}

it('stores the approved categories under the transaction type enum keys', function () {
    expect(array_keys(config('osis.finance.categories', [])))
        ->toEqualCanonicalizing(['income', 'expense']);

    foreach (TransactionType::cases() as $type) {
        expect($type->categories())->not->toBeEmpty();
    }

    expect(TransactionType::Income->label())->toBe('Pemasukan')
        ->and(TransactionType::Expense->label())->toBe('Pengeluaran');
});

it('accepts every approved income category for income', function () {
    $categories = TransactionType::Income->categories();

    expect($categories)->not->toBeEmpty();

    foreach ($categories as $category) {
        expect(financeCategoryErrors($category, TransactionType::Income->value))->toBe([]);
    }

    expect(financeCategoryErrors($categories[0], TransactionType::Income))->toBe([]);
});

it('accepts every approved expense category for expense', function () {
    $categories = TransactionType::Expense->categories();

    expect($categories)->not->toBeEmpty();

    foreach ($categories as $category) {
        expect(financeCategoryErrors($category, TransactionType::Expense->value))->toBe([]);
    }

    expect(financeCategoryErrors($categories[0], TransactionType::Expense))->toBe([]);
});

it('rejects an income category selected for expense', function () {
    $errors = financeCategoryErrors(TransactionType::Income->categories()[0], 'expense');

    expect($errors)->toHaveKey('category')
        ->and($errors['category'][0])->toBe(__('osis.finance.invalid_category'));
});

it('rejects an expense category selected for income', function () {
    $errors = financeCategoryErrors(TransactionType::Expense->categories()[0], 'income');

    expect($errors)->toHaveKey('category')
        ->and($errors['category'][0])->toBe(__('osis.finance.invalid_category'));
});

it('rejects unknown categories for every transaction type', function () {
    foreach (TransactionType::cases() as $type) {
        $errors = financeCategoryErrors('Kategori Tidak Dikenal', $type->value);

        expect($errors)->toHaveKey('category')
            ->and($errors['category'][0])->toBe(__('osis.finance.invalid_category'));
    }
});

it('rejects invalid transaction types', function () {
    $errors = financeCategoryErrors(TransactionType::Income->categories()[0], 'transfer');

    expect($errors)->toHaveKey('transaction_type')
        ->and($errors)->toHaveKey('category')
        ->and($errors['category'][0])->toBe(__('osis.finance.invalid_transaction_type'));
});

it('uses the configuration as the single source of truth', function () {
    config(['osis.finance.categories.income' => ['Dana Khusus Pengujian']]);

    expect(financeCategoryErrors('Dana Khusus Pengujian', 'income'))->toBe([])
        ->and(financeCategoryErrors('Dana Bantuan Sekolah', 'income'))->toHaveKey('category')
        ->and(financeCategoryErrors('Dana Khusus Pengujian', 'expense'))->toHaveKey('category');
});

it('creates factory categories from the configured lists', function () {
    $transactions = FinanceTransaction::factory()->count(10)->create();

    foreach ($transactions as $transaction) {
        expect($transaction->category)->toBeIn($transaction->transaction_type->categories());
    }
});
