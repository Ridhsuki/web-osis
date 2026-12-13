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
        Schema::create('beranda_media', function (Blueprint $table): void {
            $table->id();
            $table->string('judul', 255);
            $table->string('posisi', 20);
            $table->string('foto', 255);
            $table->timestamps();

            $table->index(['posisi', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beranda_media');
    }
};
