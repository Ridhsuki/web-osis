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
        Schema::create('homepage_slots', function (Blueprint $table): void {
            $table->id();
            $table->string('slot', 20)->unique();
            $table->foreignId('homepage_media_id')->nullable()->constrained('homepage_media')->nullOnDelete();
            $table->timestamps();

            $table->index('homepage_media_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('homepage_slots');
    }
};
