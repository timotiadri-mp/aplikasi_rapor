<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prestasis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->enum('kategori', ['Individu', 'Kelompok'])->default('Individu');
            $table->string('jenis_lomba', 150);
            $table->string('penyelenggara', 150);
            $table->string('hasil', 50); // Juara 1, Juara 2, Juara 3, dll.
            $table->enum('tingkat', ['Sekolah', 'Kecamatan', 'Kota/Kabupaten', 'Provinsi', 'Nasional', 'Internasional']);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('prestasi_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prestasi_id')->constrained('prestasis')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['prestasi_id', 'siswa_id'], 'prestasi_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prestasi_siswa');
        Schema::dropIfExists('prestasis');
    }
};