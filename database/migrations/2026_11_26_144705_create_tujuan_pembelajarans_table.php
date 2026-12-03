<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tujuan_pembelajarans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->enum('angkatan', ['X', 'XI', 'XII']);

            $table->string('kode_tp', 20);                 // Contoh: TP 1, TP 2
            $table->string('lingkup_materi', 150)->nullable();
            $table->text('deskripsi_tp');                  // Diawali huruf kecil & kata kerja
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tujuan_pembelajarans');
    }
};