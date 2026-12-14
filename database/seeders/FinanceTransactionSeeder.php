<?php

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Models\FinanceTransaction;
use Illuminate\Database\Seeder;

class FinanceTransactionSeeder extends Seeder
{
    /**
     * Seed the prototype OSIS finance transactions (4.950.000 income, 2.875.000 expense, 2.075.000 balance).
     */
    public function run(): void
    {
        if (! DemoContentSeeder::shouldSeed()) {
            return;
        }

        $transactions = [
            [
                'transaction_date' => '2026-01-15',
                'transaction_type' => TransactionType::Income,
                'category' => 'Dana Bantuan Sekolah',
                'description' => 'Alokasi anggaran awal program kerja OSIS semester genap SMP Baitul Quran Yogyakarta',
                'amount' => 3500000,
            ],
            [
                'transaction_date' => '2026-01-24',
                'transaction_type' => TransactionType::Expense,
                'category' => 'Program Kerja & Kegiatan',
                'description' => 'Konsumsi, perlengkapan materi, dan cetak sertifikat Latihan Dasar Kepemimpinan Siswa (LDKS)',
                'amount' => 1150000,
            ],
            [
                'transaction_date' => '2026-02-04',
                'transaction_type' => TransactionType::Income,
                'category' => 'Infaq & Kas Siswa',
                'description' => 'Himpunan infaq rutin Jum’at Berkah siswa kelas VII, VIII, dan IX',
                'amount' => 1450000,
            ],
            [
                'transaction_date' => '2026-02-05',
                'transaction_type' => TransactionType::Expense,
                'category' => 'Bakti Sosial',
                'description' => 'Pengadaan paket sembako dan santunan sosial Jum’at Berkah lingkungan sekolah',
                'amount' => 1300000,
            ],
            [
                'transaction_date' => '2026-02-15',
                'transaction_type' => TransactionType::Expense,
                'category' => 'Perlengkapan & Kesekretariatan',
                'description' => 'Pengadaan atribut mading kreatif, ATK kesekretariatan, dan papan informasi OSIS',
                'amount' => 425000,
            ],
        ];

        foreach ($transactions as $transaction) {
            $exists = FinanceTransaction::query()
                ->whereDate('transaction_date', $transaction['transaction_date'])
                ->where('transaction_type', $transaction['transaction_type'])
                ->where('category', $transaction['category'])
                ->where('amount', $transaction['amount'])
                ->where('description', $transaction['description'])
                ->exists();

            if (! $exists) {
                FinanceTransaction::query()->create($transaction);
            }
        }
    }
}
