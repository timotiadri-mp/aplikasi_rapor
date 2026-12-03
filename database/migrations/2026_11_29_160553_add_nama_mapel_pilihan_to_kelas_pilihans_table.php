<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas_pilihans', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas_pilihans', 'nama_mapel_pilihan')) {
                $table->string('nama_mapel_pilihan', 150)
                    ->nullable()
                    ->after('mata_pelajaran_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelas_pilihans', function (Blueprint $table) {
            if (Schema::hasColumn('kelas_pilihans', 'nama_mapel_pilihan')) {
                $table->dropColumn('nama_mapel_pilihan');
            }
        });
    }
};