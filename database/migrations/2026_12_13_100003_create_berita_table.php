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
        Schema::create('berita', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 255);
            $table->string('slug', 191)->unique();
            $table->longText('isi');
            $table->string('gambar', 255)->nullable();
            $table->date('tanggal');
            $table->timestamps();

            $table->index(['tanggal', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
