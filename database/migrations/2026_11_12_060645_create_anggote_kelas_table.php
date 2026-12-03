<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_kelas', function (Blueprint $table) {
            $table->id();
            
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            
            // Karena primary key tabel kelas adalah kelas_id
            $table->unsignedBigInteger('kelas_id');
            $table->foreign('kelas_id')->references('kelas_id')->on('kelas')->cascadeOnDelete();
            
            // Karena primary key tabel pengaturans adalah pengaturan_id
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')->references('pengaturan_id')->on('pengaturans')->cascadeOnDelete();
            
            $table->enum('status_akhir', ['proses', 'naik', 'tinggal', 'lulus', 'tidak_lulus'])->default('proses');
            $table->timestamps();

            // UNIQUE CONSTRAINT: 1 Siswa hanya boleh masuk 1 kelas di Tahun Ajaran/Semester yang sama
            $table->unique(['siswa_id', 'pengaturan_id'], 'siswa_ta_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_kelas');
    }
};