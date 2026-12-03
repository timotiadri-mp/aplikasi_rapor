<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas_pilihans', function (Blueprint $table) {$table->id();
            $table->unsignedBigInteger('pengaturan_id');$table->foreign('pengaturan_id')->references('pengaturan_id')->on('pengaturans')->cascadeOnDelete();

            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();$table->enum('angkatan', ['X', 'XI', 'XII']);
            $table->string('nama_kelas_pilihan', 100); // Contoh: XI Barista 1$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas_pilihans');
    }
};