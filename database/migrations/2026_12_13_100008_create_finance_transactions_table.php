<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('finance_transactions', function (Blueprint $table): void {
            $table->id();
            $table->date('transaction_date');
            $table->string('transaction_type', 20);
            $table->string('category', 100);
            $table->text('description');
            $table->unsignedBigInteger('amount');
            $table->timestamps();

            $table->index(['transaction_date', 'id']);
            $table->index(['transaction_type', 'transaction_date', 'id']);
            $table->index('category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_transactions');
    }
};
