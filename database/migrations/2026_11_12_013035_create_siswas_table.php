<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswas', function (Blueprint $table) {
            $table->id(); // PK, INT (BigInt Auto Increment)
            $table->string('nis',10)->unique();
            $table->string('nisn', 10)->nullable()->unique();
            $table->string('nama_lengkap', 150);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->date('tanggal_masuk');
            // Relasi ke tabel pengaturans untuk Tahun Pelajaran mulai masuk
            $table->foreignId('pengaturan_id')
                ->constrained('pengaturans', 'pengaturan_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->enum('status_siswa', ['aktif', 'lulus', 'mutasi', 'keluar'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswas');
    }
};
