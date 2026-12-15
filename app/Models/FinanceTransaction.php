<?php

namespace App\Models;

use App\Enums\TransactionType;
use Carbon\CarbonImmutable;
use Database\Factories\FinanceTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property CarbonImmutable $transaction_date
 * @property TransactionType $transaction_type
 * @property string $category
 * @property string $description
 * @property int $amount
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['transaction_date', 'transaction_type', 'category', 'description', 'amount'])]
class FinanceTransaction extends Model
{
    /** @use HasFactory<FinanceTransactionFactory> */
    use HasFactory;

    public const int MAX_DESCRIPTION_LENGTH = 5000;

    public const int MAX_AMOUNT = PHP_INT_MAX;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'transaction_type' => TransactionType::class,
            'amount' => 'integer',
        ];
    }
}
