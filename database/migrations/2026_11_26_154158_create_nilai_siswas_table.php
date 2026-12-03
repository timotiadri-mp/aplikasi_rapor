<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_siswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelajaran_id')
                  ->constrained('pembelajarans')
                  ->cascadeOnDelete();
            $table->foreignId('siswa_id')
                  ->constrained('siswas')
                  ->cascadeOnDelete();

            $table->decimal('rata_sumatif', 5, 2)->nullable();
            $table->decimal('nilai_sas', 5, 2)->nullable();       // SAS Teori / Project
            $table->decimal('nilai_akhir', 5, 2)->nullable();     // Nilai Akhir Rapor
            $table->string('predikat', 5)->nullable();
            $table->text('deskripsi_tertinggi')->nullable();
            $table->text('deskripsi_terendah')->nullable();
            $table->timestamps();

            $table->unique(['pembelajaran_id', 'siswa_id'], 'pembelajaran_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_siswas');
    }
};