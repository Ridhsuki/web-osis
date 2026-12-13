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
        Schema::create('dana_osis', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis', 20);
            $table->string('kategori', 100);
            $table->text('keterangan');
            $table->unsignedBigInteger('nominal');
            $table->timestamps();

            $table->index(['tanggal', 'id']);
            $table->index(['jenis', 'tanggal', 'id']);
            $table->index('kategori');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dana_osis');
    }
};
