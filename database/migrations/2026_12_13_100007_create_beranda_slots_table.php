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
        Schema::create('beranda_slots', function (Blueprint $table): void {
            $table->id();
            $table->string('slot', 20)->unique();
            $table->foreignId('beranda_media_id')->nullable()->constrained('beranda_media')->nullOnDelete();
            $table->timestamps();

            $table->index('beranda_media_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('beranda_slots');
    }
};
