<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilai_kokurikulers', function (Blueprint $table) {
            // 1. Buat unique index baru yang menyertakan pengaturan_id
            // (kokurikuler_id ditaruh di depan agar tetap aman untuk foreign key MySQL)
            $table->unique(
                ['kokurikuler_id', 'kelas_id', 'siswa_id', 'pengaturan_id'],
                'kokurikuler_kelas_siswa_ta_unik'
            );

            // 2. Hapus unique index lama
            $table->dropUnique('kokurikuler_kelas_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::table('nilai_kokurikulers', function (Blueprint $table) {
            $table->unique(
                ['kokurikuler_id', 'kelas_id', 'siswa_id'],
                'kokurikuler_kelas_siswa_unik'
            );
            $table->dropUnique('kokurikuler_kelas_siswa_ta_unik');
        });
    }
};