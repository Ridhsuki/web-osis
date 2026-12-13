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
        Schema::create('homepage_media', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 255);
            $table->string('position', 20);
            $table->string('image_path', 255);
            $table->timestamps();

            $table->index(['position', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('homepage_media');
    }
};
