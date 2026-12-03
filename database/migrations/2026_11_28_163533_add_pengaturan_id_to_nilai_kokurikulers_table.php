<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilai_kokurikulers', function (Blueprint $table) {
            if (!Schema::hasColumn('nilai_kokurikulers', 'pengaturan_id')) {
                $table->unsignedBigInteger('pengaturan_id')->nullable()->after('id');
                $table->foreign('pengaturan_id')
                      ->references('pengaturan_id')
                      ->on('pengaturans')
                      ->cascadeOnDelete();
            }
        });

        // Isi otomatis data lama dengan Tahun Pelajaran aktif saat ini
        $pengaturanAktif = DB::table('pengaturans')->where('is_active', true)->first();
        if ($pengaturanAktif) {
            DB::table('nilai_kokurikulers')
                ->whereNull('pengaturan_id')
                ->update(['pengaturan_id' => $pengaturanAktif->pengaturan_id]);
        }
    }

    public function down(): void
    {
        Schema::table('nilai_kokurikulers', function (Blueprint $table) {
            if (Schema::hasColumn('nilai_kokurikulers', 'pengaturan_id')) {
                $table->dropForeign(['pengaturan_id']);
                $table->dropColumn('pengaturan_id');
            }
        });
    }
};