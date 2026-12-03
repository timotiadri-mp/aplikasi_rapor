<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kosongkan konfigurasi global lama agar aman saat menambah kolom relasi guru & mapel
        DB::table('konfigurasi_nilais')->delete();

        // 1. Tambahkan kolom guru_id & mata_pelajaran_id beserta unique gabungan
        Schema::table('konfigurasi_nilais', function (Blueprint $table) {
            $table->foreignId('guru_id')
                  ->after('pengaturan_id')
                  ->constrained('gurus')
                  ->cascadeOnDelete();

            $table->foreignId('mata_pelajaran_id')
                  ->after('guru_id')
                  ->constrained('mata_pelajarans')
                  ->cascadeOnDelete();

            // pengaturan_id tetap di posisi pertama agar MySQL mengizinkan drop unique lama
            $table->unique(
                ['pengaturan_id', 'guru_id', 'mata_pelajaran_id'],
                'ta_guru_mapel_unik'
            );
        });

        // 2. Hapus unique lama yang hanya pada pengaturan_id
        Schema::table('konfigurasi_nilais', function (Blueprint $table) {
            $table->dropUnique('konfigurasi_nilais_pengaturan_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('konfigurasi_nilais', function (Blueprint $table) {
            $table->unique('pengaturan_id', 'konfigurasi_nilais_pengaturan_id_unique');
        });

        Schema::table('konfigurasi_nilais', function (Blueprint $table) {
            $table->dropUnique('ta_guru_mapel_unik');
            $table->dropForeign(['guru_id']);
            $table->dropForeign(['mata_pelajaran_id']);
            $table->dropColumn(['guru_id', 'mata_pelajaran_id']);
        });
    }
};