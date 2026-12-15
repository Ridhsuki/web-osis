<?php

use App\Enums\TransactionType;
use App\Models\Division;
use App\Models\FinanceTransaction;
use App\Models\NewsArticle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot access any admin finance endpoint', function () {
    $transaction = FinanceTransaction::factory()->income()->create([
        'transaction_date' => '2026-04-01',
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Saldo awal rahasia',
        'amount' => 1_500_000,
    ]);

    $this->get(route('admin.finance.index'))
        ->assertRedirect(route('login'));

    $this->post(route('admin.finance.store'), [
        'transaction_date' => '2026-04-02',
        'transaction_type' => TransactionType::Income->value,
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Percobaan tamu',
        'amount' => '100000',
    ])->assertRedirect(route('login'));

    $this->put(route('admin.finance.update', $transaction), [
        'transaction_date' => '2026-04-03',
        'transaction_type' => TransactionType::Income->value,
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Diubah tamu PUT',
        'amount' => '200000',
    ])->assertRedirect(route('login'));

    $this->patch(route('admin.finance.update', $transaction), [
        'transaction_date' => '2026-04-03',
        'transaction_type' => TransactionType::Income->value,
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Diubah tamu PATCH',
        'amount' => '200000',
    ])->assertRedirect(route('login'));

    $this->delete(route('admin.finance.destroy', $transaction))
        ->assertRedirect(route('login'));

    expect(FinanceTransaction::query()->count())->toBe(1)
        ->and($transaction->fresh()?->description)->toBe('Saldo awal rahasia');
});

test('authenticated administrators can view empty finance ledger with zero summary', function () {
    $user = User::factory()->withoutEmail()->create();

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/finance/index')
            ->has('transactions', 0)
            ->where('total_transactions', 0)
            ->where('summary.income', '0')
            ->where('summary.expense', '0')
            ->where('summary.balance', '0')
            ->where('summary.is_negative', false)
            ->where('categories.income', TransactionType::Income->categories())
            ->where('categories.expense', TransactionType::Expense->categories())
            ->where('filters.transaction_type', null)
            ->where('filters.q', null),
        );
});

test('authenticated administrators can create income and expense transactions with trimmed descriptions and integer amounts', function () {
    $user = User::factory()->create();

    $incomeResponse = $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-10',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => '  Pemasukan dana kegiatan semester genap  ',
            'amount' => '3500000',
        ]);

    $incomeResponse->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.finance.index'));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => sprintf('Transaksi pemasukan "%s" berhasil dicatat.', TransactionType::Income->categories()[0]),
    ]);

    $expenseResponse = $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2030-01-15',
            'transaction_type' => TransactionType::Expense->value,
            'category' => TransactionType::Expense->categories()[0],
            'description' => '  Pembelian perlengkapan acara  ',
            'amount' => 1_250_000,
        ]);

    $expenseResponse->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.finance.index'));

    $transactions = FinanceTransaction::query()->orderBy('id')->get();

    expect($transactions)->toHaveCount(2)
        ->and($transactions[0]->transaction_date->toDateString())->toBe('2026-05-10')
        ->and($transactions[0]->transaction_type)->toBe(TransactionType::Income)
        ->and($transactions[0]->description)->toBe('Pemasukan dana kegiatan semester genap')
        ->and($transactions[0]->amount)->toBeInt()->toBe(3_500_000)
        ->and($transactions[1]->transaction_date->toDateString())->toBe('2030-01-15')
        ->and($transactions[1]->transaction_type)->toBe(TransactionType::Expense)
        ->and($transactions[1]->description)->toBe('Pembelian perlengkapan acara')
        ->and($transactions[1]->amount)->toBeInt()->toBe(1_250_000);
});

test('authenticated administrators can update and delete transactions while preserving active filters', function () {
    $user = User::factory()->create();

    $transaction = FinanceTransaction::factory()->income()->create([
        'transaction_date' => '2026-04-10',
        'category' => TransactionType::Income->categories()[0],
        'description' => 'Kas awal rapat',
        'amount' => 500_000,
    ]);

    $updateResponse = $this->actingAs($user)
        ->put(route('admin.finance.update', [
            'financeTransaction' => $transaction,
            'q' => 'konsumsi',
        ]), [
            'transaction_date' => '2026-04-12',
            'transaction_type' => TransactionType::Expense->value,
            'category' => TransactionType::Expense->categories()[2],
            'description' => '  Konsumsi rapat koordinasi  ',
            'amount' => '275000',
        ]);

    $updateResponse->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.finance.index', ['q' => 'konsumsi']));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => sprintf('Transaksi pengeluaran "%s" berhasil diperbarui.', TransactionType::Expense->categories()[2]),
    ]);

    $fresh = $transaction->fresh();

    expect($fresh)->not->toBeNull()
        ->and($fresh?->transaction_date->toDateString())->toBe('2026-04-12')
        ->and($fresh?->transaction_type)->toBe(TransactionType::Expense)
        ->and($fresh?->category)->toBe(TransactionType::Expense->categories()[2])
        ->and($fresh?->description)->toBe('Konsumsi rapat koordinasi')
        ->and($fresh?->amount)->toBeInt()->toBe(275_000);

    $deleteResponse = $this->actingAs($user)
        ->delete(route('admin.finance.destroy', [
            'financeTransaction' => $transaction,
            'transaction_type' => 'expense',
            'q' => 'konsumsi',
        ]));

    $deleteResponse->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.finance.index', [
            'transaction_type' => 'expense',
            'q' => 'konsumsi',
        ]));

    expect(session('inertia.flash_data.toast'))->toBe([
        'type' => 'success',
        'message' => sprintf('Transaksi pengeluaran "%s" berhasil dihapus.', TransactionType::Expense->categories()[2]),
    ])
        ->and(FinanceTransaction::query()->count())->toBe(0);
});

test('category validation accepts configured categories per type and rejects mismatched or unknown categories', function () {
    $user = User::factory()->create();

    foreach (TransactionType::Income->categories() as $category) {
        $this->actingAs($user)
            ->post(route('admin.finance.store'), [
                'transaction_date' => '2026-05-01',
                'transaction_type' => TransactionType::Income->value,
                'category' => $category,
                'description' => 'Valid income category',
                'amount' => '10000',
            ])
            ->assertSessionHasNoErrors();
    }

    foreach (TransactionType::Expense->categories() as $category) {
        $this->actingAs($user)
            ->post(route('admin.finance.store'), [
                'transaction_date' => '2026-05-01',
                'transaction_type' => TransactionType::Expense->value,
                'category' => $category,
                'description' => 'Valid expense category',
                'amount' => '10000',
            ])
            ->assertSessionHasNoErrors();
    }

    // Income rejects expense category
    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-01',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Expense->categories()[0],
            'description' => 'Kategori salah',
            'amount' => '10000',
        ])
        ->assertSessionHasErrors('category');

    // Expense rejects income category
    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-01',
            'transaction_type' => TransactionType::Expense->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Kategori salah',
            'amount' => '10000',
        ])
        ->assertSessionHasErrors('category');

    // Unknown category rejected
    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-01',
            'transaction_type' => TransactionType::Income->value,
            'category' => 'Kategori Tidak Dikenal',
            'description' => 'Kategori palsu',
            'amount' => '10000',
        ])
        ->assertSessionHasErrors('category');

    // Invalid transaction type rejected
    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-01',
            'transaction_type' => 'transfer',
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Jenis tidak valid',
            'amount' => '10000',
        ])
        ->assertSessionHasErrors(['transaction_type', 'category']);
});

test('changing transaction type on update requires a compatible category and respects config source of truth', function () {
    $user = User::factory()->create();
    $transaction = FinanceTransaction::factory()->income()->create([
        'category' => TransactionType::Income->categories()[0],
    ]);

    // Switching to expense while keeping old income category fails
    $this->actingAs($user)
        ->put(route('admin.finance.update', $transaction), [
            'transaction_date' => '2026-05-02',
            'transaction_type' => TransactionType::Expense->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Harus gagal kategori',
            'amount' => '50000',
        ])
        ->assertSessionHasErrors('category');

    expect($transaction->fresh()?->transaction_type)->toBe(TransactionType::Income);

    // Configuration stays single source of truth for both validation and frontend props
    config(['osis.finance.categories.income' => ['Dana Khusus Uji']]);

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.income', ['Dana Khusus Uji']),
        );

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-02',
            'transaction_type' => TransactionType::Income->value,
            'category' => 'Dana Bantuan Sekolah',
            'description' => 'Kategori lama tidak lagi aktif',
            'amount' => '50000',
        ])
        ->assertSessionHasErrors('category');

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-02',
            'transaction_type' => TransactionType::Income->value,
            'category' => 'Dana Khusus Uji',
            'description' => 'Kategori baru dari config',
            'amount' => '50000',
        ])
        ->assertSessionHasNoErrors();
});

test('amount validation rejects zero, negative, decimal, non-numeric, scientific notation, formatted, and out-of-range values', function (mixed $invalidAmount) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-05',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Pengujian nominal tidak valid',
            'amount' => $invalidAmount,
        ])
        ->assertSessionHasErrors('amount');

    expect(FinanceTransaction::query()->count())->toBe(0);
})->with([
    'zero int' => [0],
    'zero string' => ['0'],
    'negative int' => [-1000],
    'negative string' => ['-1000'],
    'decimal float' => [100.5],
    'decimal string dot' => ['100.5'],
    'decimal trailing zero string' => ['100.0'],
    'decimal string comma' => ['100,50'],
    'non-numeric string' => ['abc'],
    'whitespace only' => ['   '],
    'scientific notation lower' => ['1e5'],
    'scientific notation upper' => ['1E6'],
    'currency prefix formatted' => ['Rp 50.000'],
    'dot thousands formatted' => ['50.000'],
    'comma thousands formatted' => ['50,000'],
    'explicit plus sign' => ['+50000'],
    'boolean true' => [true],
    'exceeds signed 64-bit PHP int max' => ['9223372036854775808'],
    'huge overflow string' => ['99999999999999999999'],
]);

test('required fields reject missing or whitespace-only inputs and invalid dates', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => 'bukan-tanggal',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => '    ',
            'amount' => '',
        ])
        ->assertSessionHasErrors(['transaction_date', 'description', 'amount']);

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-05',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => str_repeat('a', FinanceTransaction::MAX_DESCRIPTION_LENGTH + 1),
            'amount' => '10000',
        ])
        ->assertSessionHasErrors('description');
});

test('large positive integer amounts beyond JavaScript safe integer range are persisted and serialized as exact decimal strings', function () {
    $user = User::factory()->create();
    $largeUnsafeJsAmount = '9007199254740993'; // Number.MAX_SAFE_INTEGER + 2

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-05-05',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Nominal besar presisi tinggi',
            'amount' => $largeUnsafeJsAmount,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.0.amount', $largeUnsafeJsAmount)
            ->where('summary.income', $largeUnsafeJsAmount)
            ->where('summary.expense', '0')
            ->where('summary.balance', $largeUnsafeJsAmount)
            ->where('summary.is_negative', false),
        );
});

test('summary totals and balance reflect unfiltered ledger, negative balance, zero balance, and filtered subsets', function () {
    $user = User::factory()->create();

    FinanceTransaction::factory()->income()->create([
        'transaction_date' => '2026-05-01',
        'category' => 'Dana Bantuan Sekolah',
        'description' => 'Dana awal rapat OSIS',
        'amount' => 1_000_000,
    ]);
    FinanceTransaction::factory()->income()->create([
        'transaction_date' => '2026-05-02',
        'category' => 'Infaq & Kas Siswa',
        'description' => 'Kas rutin mingguan',
        'amount' => 500_000,
    ]);
    FinanceTransaction::factory()->expense()->create([
        'transaction_date' => '2026-05-03',
        'category' => 'Konsumsi Rapat & Acara',
        'description' => 'Snack rapat pengurus OSIS',
        'amount' => 1_800_000,
    ]);
    FinanceTransaction::factory()->expense()->create([
        'transaction_date' => '2026-05-04',
        'category' => 'Bakti Sosial',
        'description' => 'Santunan warga sekitar',
        'amount' => 200_000,
    ]);

    // Unfiltered: income 1.500.000, expense 2.000.000, balance -500.000 (negative preserved)
    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 4)
            ->where('summary.income', '1500000')
            ->where('summary.expense', '2000000')
            ->where('summary.balance', '-500000')
            ->where('summary.is_negative', true),
        );

    // Income-only filter: income 1.500.000, expense 0, balance 1.500.000
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['transaction_type' => 'income']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('filters.transaction_type', 'income')
            ->where('summary.income', '1500000')
            ->where('summary.expense', '0')
            ->where('summary.balance', '1500000')
            ->where('summary.is_negative', false),
        );

    // Expense-only filter: income 0, expense 2.000.000, balance -2.000.000
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['transaction_type' => 'expense']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('filters.transaction_type', 'expense')
            ->where('summary.income', '0')
            ->where('summary.expense', '2000000')
            ->where('summary.balance', '-2000000')
            ->where('summary.is_negative', true),
        );

    // Search matching description across both types ("rapat"): income 1.000.000, expense 1.800.000, balance -800.000
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['q' => 'rapat']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('filters.q', 'rapat')
            ->where('summary.income', '1000000')
            ->where('summary.expense', '1800000')
            ->where('summary.balance', '-800000')
            ->where('summary.is_negative', true),
        );

    // Search matching category ("Bakti Sosial"): income 0, expense 200.000, balance -200.000
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['q' => 'Bakti Sosial']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('summary.income', '0')
            ->where('summary.expense', '200000')
            ->where('summary.balance', '-200000')
            ->where('summary.is_negative', true),
        );

    // Combined type + search filter ("income" + "rapat"): income 1.000.000, expense 0, balance 1.000.000
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['transaction_type' => 'income', 'q' => 'rapat']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('filters.transaction_type', 'income')
            ->where('filters.q', 'rapat')
            ->where('summary.income', '1000000')
            ->where('summary.expense', '0')
            ->where('summary.balance', '1000000')
            ->where('summary.is_negative', false),
        );

    // Empty filtered result returns zeroes
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['q' => 'tidak-ada-kecocokan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 0)
            ->where('total_transactions', 4)
            ->where('summary.income', '0')
            ->where('summary.expense', '0')
            ->where('summary.balance', '0')
            ->where('summary.is_negative', false),
        );
});

test('zero balance is marked as not negative', function () {
    $user = User::factory()->create();

    FinanceTransaction::factory()->income()->create(['amount' => 750_000]);
    FinanceTransaction::factory()->expense()->create(['amount' => 750_000]);

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.income', '750000')
            ->where('summary.expense', '750000')
            ->where('summary.balance', '0')
            ->where('summary.is_negative', false),
        );
});

test('invalid type filter is normalized safely and LIKE wildcards in search are escaped', function () {
    $user = User::factory()->create();

    FinanceTransaction::factory()->income()->create([
        'description' => 'Diskon 100% acara',
        'amount' => 300_000,
    ]);
    FinanceTransaction::factory()->income()->create([
        'description' => 'Pembayaran biasa',
        'amount' => 200_000,
    ]);

    // Invalid type filter falls back to unfiltered safely
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['transaction_type' => 'invalid-type']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 2)
            ->where('filters.transaction_type', null)
            ->where('summary.income', '500000'),
        );

    // Literal '%' search only matches the record containing '%'
    $this->actingAs($user)
        ->get(route('admin.finance.index', ['q' => '100%']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 1)
            ->where('transactions.0.description', 'Diskon 100% acara')
            ->where('summary.income', '300000'),
        );
});

test('transactions are ordered newest date first then ID DESC, pagination preserves filters, and summary aggregates all filtered rows in SQL', function () {
    $user = User::factory()->create();

    // 18 income rows matching "rapat" across 2 pages (15 per page)
    $createdIds = [];
    for ($i = 1; $i <= 18; $i++) {
        $transaction = FinanceTransaction::factory()->income()->create([
            'transaction_date' => $i <= 3 ? '2026-06-15' : '2026-06-01',
            'category' => 'Dana Bantuan Sekolah',
            'description' => sprintf('Rapat koordinasi ke-%d', $i),
            'amount' => 100_000,
        ]);
        $createdIds[] = $transaction->id;
    }

    // 1 unrelated expense row excluded by filter
    FinanceTransaction::factory()->expense()->create([
        'transaction_date' => '2026-06-20',
        'category' => 'Bakti Sosial',
        'description' => 'Bantuan sosial',
        'amount' => 999_000,
    ]);

    DB::enableQueryLog();

    try {
        $pageOne = $this->actingAs($user)
            ->get(route('admin.finance.index', ['transaction_type' => 'income', 'q' => 'rapat']))
            ->assertOk();

        $queries = DB::getQueryLog();
    } finally {
        DB::disableQueryLog();
        DB::flushQueryLog();
    }

    // Summary must use SQL SUM aggregate, and total must reflect all 18 matching rows (1.800.000), not just 15 on page 1
    $aggregateQueries = collect($queries)->filter(
        fn (array $query): bool => str_contains(strtolower($query['query']), 'sum('),
    );

    expect($aggregateQueries)->toHaveCount(1)
        ->and(count($queries))->toBeLessThanOrEqual(4);

    $pageOne->assertInertia(fn (Assert $page) => $page
        ->has('transactions', 15)
        // First 3 rows have date 2026-06-15 ordered by id DESC: IDs #3, #2, #1
        ->where('transactions.0.id', $createdIds[2])
        ->where('transactions.1.id', $createdIds[1])
        ->where('transactions.2.id', $createdIds[0])
        ->where('summary.income', '1800000')
        ->where('summary.expense', '0')
        ->where('summary.balance', '1800000')
        ->where('pagination.current_page', 1)
        ->where('pagination.last_page', 2)
        ->where('pagination.total', 18),
    );

    // Page 2 keeps the same summary (1.800.000) and remaining 3 rows
    $pageTwo = $this->actingAs($user)
        ->get(route('admin.finance.index', [
            'transaction_type' => 'income',
            'q' => 'rapat',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('transactions', 3)
            ->where('summary.income', '1800000')
            ->where('pagination.current_page', 2)
            ->where('filters.transaction_type', 'income')
            ->where('filters.q', 'rapat'),
        );

    $pageTwoProps = $pageTwo->inertiaProps();
    $paginationLinks = $pageTwoProps['pagination']['links'] ?? [];

    expect($paginationLinks[0]['url'])->toContain('transaction_type=income')
        ->and($paginationLinks[0]['url'])->toContain('q=rapat');

    // Out-of-range page redirects to last valid page preserving filters
    $this->actingAs($user)
        ->get(route('admin.finance.index', [
            'transaction_type' => 'income',
            'q' => 'rapat',
            'page' => 99,
        ]))
        ->assertRedirect(route('admin.finance.index', [
            'transaction_type' => 'income',
            'q' => 'rapat',
            'page' => 2,
        ]));
});

test('public routes and inertia shared props never expose finance transactions or totals', function () {
    $division = Division::factory()->create(['name' => 'Divisi Humas']);
    $article = NewsArticle::factory()->create([
        'title' => 'Publikasi Kegiatan',
        'slug' => 'publikasi-kegiatan',
    ]);

    FinanceTransaction::factory()->income()->create([
        'category' => 'Sponsorship & Donatur',
        'description' => 'Donasi rahasia bendahara OSIS',
        'amount' => 876_543_210,
    ]);

    $publicUrls = [
        route('home'),
        route('divisions.index'),
        route('members.index', ['division_id' => $division->id]),
        route('news.index'),
        route('news.show', $article->slug),
        route('gallery.index'),
    ];

    foreach ($publicUrls as $url) {
        $response = $this->get($url)->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->missing('finance')
            ->missing('financeTransactions')
            ->missing('summary')
            ->missing('transactions')
            ->etc(),
        );

        expect($response->getContent())
            ->not->toContain('Donasi rahasia bendahara OSIS')
            ->not->toContain('876543210');
    }
});

test('max PHP integer amount is accepted and admin navigation points Dana OSIS to the live Wayfinder route', function () {
    $user = User::factory()->create();
    $maxAmount = (string) FinanceTransaction::MAX_AMOUNT;

    $this->actingAs($user)
        ->post(route('admin.finance.store'), [
            'transaction_date' => '2026-07-01',
            'transaction_type' => TransactionType::Income->value,
            'category' => TransactionType::Income->categories()[0],
            'description' => 'Batas maksimum integer 64-bit',
            'amount' => $maxAmount,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($user)
        ->get(route('admin.finance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('transactions.0.amount', $maxAmount)
            ->where('summary.income', $maxAmount)
            ->where('summary.balance', $maxAmount),
        );

    $navigationSource = file_get_contents(resource_path('js/lib/admin-navigation.ts'));
    $rupiahSource = file_get_contents(resource_path('js/lib/format-rupiah.ts'));

    expect($navigationSource)->not->toBeFalse()
        ->and($navigationSource)->toContain("from '@/routes/admin/finance'")
        ->and($navigationSource)->toContain('href: financeIndex.url()')
        ->and($navigationSource)->not->toContain('href: null')
        ->and($rupiahSource)->not->toBeFalse()
        ->and($rupiahSource)->toContain('BigInt')
        ->and($rupiahSource)->not->toContain('parseFloat');
});
