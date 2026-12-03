<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interval_kktps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konfigurasi_nilai_id')
                  ->constrained('konfigurasi_nilais')
                  ->cascadeOnDelete();

            $table->string('predikat', 5);                // Contoh: A, B, C, D
            $table->unsignedTinyInteger('nilai_min');     // Contoh: 0, 71, 81, 91
            $table->unsignedTinyInteger('nilai_max');     // Contoh: 70, 80, 90, 100
            $table->string('deskripsi', 255);             // Contoh: Mencapai kompetensi Mahir dalam
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interval_kktps');
    }
};