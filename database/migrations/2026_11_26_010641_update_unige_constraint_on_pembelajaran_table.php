<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat unique index baru terlebih dahulu (mata_pelajaran_id tetap di posisi pertama)
        Schema::table('pembelajarans', function (Blueprint $table) {
            $table->unique(
                ['mata_pelajaran_id', 'kelas_id', 'pengaturan_id', 'guru_id'],
                'guru_mapel_kelas_ta_unik'
            );
        });

        // 2. Setelah index pengganti ada, baru hapus index lama
        Schema::table('pembelajarans', function (Blueprint $table) {
            $table->dropUnique('mapel_kelas_ta_unik');
        });
    }

    public function down(): void
    {
        Schema::table('pembelajarans', function (Blueprint $table) {
            $table->unique(
                ['mata_pelajaran_id', 'kelas_id', 'pengaturan_id'],
                'mapel_kelas_ta_unik'
            );
        });

        Schema::table('pembelajarans', function (Blueprint $table) {
            $table->dropUnique('guru_mapel_kelas_ta_unik');
        });
    }
};