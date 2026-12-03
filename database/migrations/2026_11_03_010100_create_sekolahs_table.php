<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sekolahs', function (Blueprint $table) {
            $table->id('sekolah_id'); // Primary Key custom
            $table->string('nama_sekolah', 100);
            $table->string('npsn', 15)->unique(); // NPSN standar Kemendikbud (8 digit)
            $table->text('alamat');
            $table->string('kode_pos', 10);
            $table->string('telepon', 20)->nullable();
            $table->string('kelurahan', 100);
            $table->string('kecamatan', 100);
            $table->string('kabupaten_kota', 100);
            $table->string('provinsi', 100);
            $table->string('website', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('kurikulum', 50); // Contoh: Kurikulum Merdeka
            $table->enum('akreditasi', ['A', 'B', 'C', 'TT'])->default('A'); // TT = Tidak Terakreditasi
            $table->string('logo')->nullable();
            // Relasi 1:1 ke tabel kepala_sekolah (wajib pakai unique)
            $table->foreignId('kepalasekolah_id')
                ->unique()
                ->constrained('kepala_sekolahs', 'kepalasekolah_id')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sekolahs');
    }
};
