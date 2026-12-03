<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_pilihans', function (Blueprint $table) {$table->id();
            $table->foreignId('kelas_pilihan_id')->constrained('kelas_pilihans')->cascadeOnDelete();$table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();

            $table->decimal('rata_sumatif', 5, 2)->nullable();
            $table->decimal('nilai_sas', 5, 2)->nullable();$table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('predikat', 5)->nullable();$table->text('deskripsi_tertinggi')->nullable();
            $table->text('deskripsi_terendah')->nullable();$table->timestamps();

            $table->unique(['kelas_pilihan_id', 'siswa_id'], 'nilai_pilihan_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_pilihans');
    }
};