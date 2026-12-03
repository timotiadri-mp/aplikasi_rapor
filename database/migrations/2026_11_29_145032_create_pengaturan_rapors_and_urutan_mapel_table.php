<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom no_urut pada tabel mata_pelajarans
        Schema::table('mata_pelajarans', function (Blueprint $table) {
            if (!Schema::hasColumn('mata_pelajarans', 'no_urut')) {
                $table->unsignedInteger('no_urut')->default(99)->after('kelompok');
            }
        });

        // 2. Buat tabel pengaturan_rapors
        Schema::create('pengaturan_rapors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id')->unique();
            $table->enum('ukuran_kertas', ['A4', 'F4'])->default('A4');
            $table->string('tempat_rapor', 100)->default('Denpasar');
            $table->date('tanggal_rapor')->nullable();
            $table->boolean('nama_kapital')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_rapors');

        Schema::table('mata_pelajarans', function (Blueprint $table) {
            if (Schema::hasColumn('mata_pelajarans', 'no_urut')) {
                $table->dropColumn('no_urut');
            }
        });
    }
};