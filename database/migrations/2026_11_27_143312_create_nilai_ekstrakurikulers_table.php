<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_ekstrakurikulers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_id');
            $table->foreign('kelas_id')
                  ->references('kelas_id')
                  ->on('kelas')
                  ->cascadeOnDelete();

            $table->foreignId('siswa_id')
                  ->constrained('siswas')
                  ->cascadeOnDelete();

            $table->foreignId('ekstrakurikuler_id')
                  ->constrained('ekstrakurikulers')
                  ->cascadeOnDelete();

            $table->enum('predikat', ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'])->default('Baik');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            // 1 siswa bisa ikut banyak ekstra, tapi tidak boleh duplikat ekstra yang sama di TA/semester yang sama
            $table->unique(['pengaturan_id', 'siswa_id', 'ekstrakurikuler_id'], 'nilai_ekstra_ta_siswa_ekstra_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_ekstrakurikulers');
    }
};