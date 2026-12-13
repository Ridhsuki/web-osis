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
        Schema::create('anggota', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('divisi_id')->constrained('divisi')->restrictOnDelete();
            $table->string('nama', 150);
            $table->string('jenis_kelamin', 20);
            $table->string('foto', 255)->nullable();
            $table->text('visi_misi');
            $table->timestamps();

            $table->index(['divisi_id', 'jenis_kelamin']);
            $table->index('jenis_kelamin');
            $table->index('nama');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota');
    }
};
