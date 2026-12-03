<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kehadiran_catatans', function (Blueprint $table) {$table->id();
            $table->unsignedBigInteger('pengaturan_id');$table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_id');$table->foreign('kelas_id')
                  ->references('kelas_id')
                  ->on('kelas')
                  ->cascadeOnDelete();

            $table->foreignId('siswa_id')
                  ->constrained('siswas')
                  ->cascadeOnDelete();

            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);$table->unsignedSmallInteger('tanpa_keterangan')->default(0);
            $table->text('catatan_wali_kelas')->nullable();$table->timestamps();

            $table->unique(['pengaturan_id', 'kelas_id', 'siswa_id'], 'kehadiran_ta_kelas_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran_catatans');
    }
};