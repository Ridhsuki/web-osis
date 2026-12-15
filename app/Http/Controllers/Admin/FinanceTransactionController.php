<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Finance\FinanceSummary;
use App\Concerns\FiltersFinanceTransactions;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFinanceTransactionRequest;
use App\Http\Requests\Admin\UpdateFinanceTransactionRequest;
use App\Models\FinanceTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceTransactionController extends Controller
{
    use FiltersFinanceTransactions;

    private const int PER_PAGE = 15;

    /**
     * Display the authenticated Dana OSIS ledger with SQL-aggregated summary cards and filters.
     */
    public function index(Request $request, FinanceSummary $financeSummary): Response|RedirectResponse
    {
        $transactionType = $this->normalizedTransactionType($request->query('transaction_type'));
        $search = $this->normalizedFinanceSearch($request->query('q'));

        $filters = [
            'transaction_type' => $transactionType?->value,
            'q' => $search,
        ];

        $hasActiveFilters = $transactionType !== null || $search !== null;
        $filteredQuery = $this->applyFinanceFilters(FinanceTransaction::query(), $transactionType, $search);

        $summary = $financeSummary->handle($filteredQuery);

        $transactions = (clone $filteredQuery)
            ->select([
                'id',
                'transaction_date',
                'transaction_type',
                'category',
                'description',
                'amount',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->appends(array_filter($filters, fn (mixed $value): bool => $value !== null));

        if ($transactions->currentPage() > $transactions->lastPage()) {
            $query = array_filter(
                $filters,
                fn (mixed $value): bool => $value !== null,
            );

            if ($transactions->lastPage() > 1) {
                $query['page'] = $transactions->lastPage();
            }

            return to_route('admin.finance.index', $query);
        }

        $links = $transactions->linkCollection()->values();
        $lastLinkIndex = $links->count() - 1;
        $totalTransactions = $hasActiveFilters
            ? FinanceTransaction::query()->count()
            : $transactions->total();

        $categories = [];

        foreach (TransactionType::cases() as $type) {
            $categories[$type->value] = $type->categories();
        }

        return Inertia::render('admin/finance/index', [
            'transactions' => $transactions
                ->getCollection()
                ->map(fn (FinanceTransaction $transaction): array => [
                    'id' => $transaction->id,
                    'transaction_date' => $transaction->transaction_date->toDateString(),
                    'transaction_type' => $transaction->transaction_type->value,
                    'transaction_type_label' => $transaction->transaction_type->label(),
                    'category' => $transaction->category,
                    'description' => $transaction->description,
                    'amount' => (string) $transaction->amount,
                ])
                ->all(),
            'summary' => [
                'income' => (string) $summary['income'],
                'expense' => (string) $summary['expense'],
                'balance' => (string) $summary['balance'],
                'is_negative' => $summary['is_negative'],
            ],
            'categories' => $categories,
            'transaction_types' => array_map(
                fn (TransactionType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ],
                TransactionType::cases(),
            ),
            'filters' => $filters,
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
                'links' => $links
                    ->map(fn (array $link, int $index): array => [
                        'label' => match ($index) {
                            0 => 'Sebelumnya',
                            $lastLinkIndex => 'Berikutnya',
                            default => (string) $link['label'],
                        },
                        'url' => $link['url'],
                        'active' => (bool) $link['active'],
                    ])
                    ->all(),
            ],
            'total_transactions' => $totalTransactions,
            'default_transaction_date' => CarbonImmutable::now()->toDateString(),
        ]);
    }

    /**
     * Store a newly recorded finance transaction.
     */
    public function store(StoreFinanceTransactionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $transaction = FinanceTransaction::query()->create([
            'transaction_date' => CarbonImmutable::parse($validated['transaction_date'])->toDateString(),
            'transaction_type' => $validated['transaction_type'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'amount' => (int) $validated['amount'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Transaksi %s "%s" berhasil dicatat.',
                mb_strtolower($transaction->transaction_type->label(), 'UTF-8'),
                $transaction->category,
            ),
        ]);

        return to_route('admin.finance.index');
    }

    /**
     * Update the specified finance transaction.
     */
    public function update(UpdateFinanceTransactionRequest $request, FinanceTransaction $financeTransaction): RedirectResponse
    {
        $validated = $request->validated();

        $financeTransaction->update([
            'transaction_date' => CarbonImmutable::parse($validated['transaction_date'])->toDateString(),
            'transaction_type' => $validated['transaction_type'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'amount' => (int) $validated['amount'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Transaksi %s "%s" berhasil diperbarui.',
                mb_strtolower($financeTransaction->transaction_type->label(), 'UTF-8'),
                $financeTransaction->category,
            ),
        ]);

        return to_route('admin.finance.index', $this->preservedIndexQuery($request));
    }

    /**
     * Delete the specified finance transaction.
     */
    public function destroy(Request $request, FinanceTransaction $financeTransaction): RedirectResponse
    {
        $typeLabel = $financeTransaction->transaction_type->label();
        $category = $financeTransaction->category;

        $financeTransaction->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf(
                'Transaksi %s "%s" berhasil dihapus.',
                mb_strtolower($typeLabel, 'UTF-8'),
                $category,
            ),
        ]);

        return to_route('admin.finance.index', $this->preservedIndexQuery($request));
    }

    /**
     * Preserve normalized listing filters and page query parameters after mutations.
     *
     * @return array<string, int|string>
     */
    private function preservedIndexQuery(Request $request): array
    {
        $query = [];

        $transactionType = $this->normalizedTransactionType($request->query('transaction_type'));
        $search = $this->normalizedFinanceSearch($request->query('q'));
        $page = filter_var(
            $request->query('page'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 2]],
        );

        if ($transactionType !== null) {
            $query['transaction_type'] = $transactionType->value;
        }

        if ($search !== null) {
            $query['q'] = $search;
        }

        if ($page !== false) {
            $query['page'] = $page;
        }

        return $query;
    }
}
