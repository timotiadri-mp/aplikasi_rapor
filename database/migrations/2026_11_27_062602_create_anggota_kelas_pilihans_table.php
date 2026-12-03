<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_kelas_pilihans', function (Blueprint $table) {$table->id();
            $table->foreignId('kelas_pilihan_id')->constrained('kelas_pilihans')->cascadeOnDelete();$table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_asal_id');
            $table->foreign('kelas_asal_id')->references('kelas_id')->on('kelas')->cascadeOnDelete();$table->timestamps();

            $table->unique(['kelas_pilihan_id', 'siswa_id'], 'kelas_pilihan_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_kelas_pilihans');
    }
};