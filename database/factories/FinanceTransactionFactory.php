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

                return fake()->randomElement($resolvedType->categories());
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
