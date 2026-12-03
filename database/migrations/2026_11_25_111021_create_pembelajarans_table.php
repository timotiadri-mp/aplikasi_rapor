<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_id');
            $table->foreign('kelas_id')->references('kelas_id')->on('kelas')->cascadeOnDelete();

            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')->references('pengaturan_id')->on('pengaturans')->cascadeOnDelete();

            $table->timestamps();

            // 1 Mapel di 1 Kelas pada Tahun Ajaran yang sama hanya diampu oleh 1 Guru
            $table->unique(['mata_pelajaran_id', 'kelas_id', 'pengaturan_id'], 'mapel_kelas_ta_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembelajarans');
    }
};