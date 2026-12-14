<?php

namespace Database\Factories;

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinanceTransaction>
 */
class FinanceTransactionFactory extends Factory
{
    /**
     * @var list<string>
     */
    private const array INCOME_CATEGORIES = [
        'Dana Bantuan Sekolah',
        'Infaq & Kas Siswa',
        'Sponsorship & Donatur',
        'Sisa Anggaran Kegiatan',
        'Pemasukan Lainnya',
    ];

    /**
     * @var list<string>
     */
    private const array EXPENSE_CATEGORIES = [
        'Program Kerja & Kegiatan',
        'Perlengkapan & Kesekretariatan',
        'Konsumsi Rapat & Acara',
        'Bakti Sosial',
        'Publikasi & Dokumentasi',
        'Pengeluaran Lainnya',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(TransactionType::cases());

        return [
            'transaction_date' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'transaction_type' => $type,
            'category' => function (array $attributes) use ($type): string {
                $resolvedType = $attributes['transaction_type'] ?? $type;

                if (! $resolvedType instanceof TransactionType) {
                    $resolvedType = TransactionType::from((string) $resolvedType);
                }

                return $resolvedType === TransactionType::Income
                    ? fake()->randomElement(self::INCOME_CATEGORIES)
                    : fake()->randomElement(self::EXPENSE_CATEGORIES);
            },
            'description' => function (array $attributes) use ($type): string {
                $resolvedType = $attributes['transaction_type'] ?? $type;

                if (! $resolvedType instanceof TransactionType) {
                    $resolvedType = TransactionType::from((string) $resolvedType);
                }

                return $resolvedType === TransactionType::Income
                    ? 'Penerimaan dana kegiatan OSIS SMP Baitul Quran Yogyakarta.'
                    : 'Pengeluaran operasional program kerja OSIS SMP Baitul Quran Yogyakarta.';
            },
            'amount' => fake()->numberBetween(50, 5000) * 1000,
        ];
    }

    /**
     * Configure the transaction as income (Pemasukan).
     */
    public function income(): static
    {
        return $this->state(fn (array $attributes): array => [
            'transaction_type' => TransactionType::Income,
        ]);
    }

    /**
     * Configure the transaction as expense (Pengeluaran).
     */
    public function expense(): static
    {
        return $this->state(fn (array $attributes): array => [
            'transaction_type' => TransactionType::Expense,
        ]);
    }
}
