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
        Schema::create('pilar', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 191);
            $table->text('deskripsi');
            $table->string('avatar', 255)->nullable();
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['urutan', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pilar');
    }
};
