<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wali_kelas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_id');
            $table->foreign('kelas_id')
                  ->references('kelas_id')
                  ->on('kelas')
                  ->cascadeOnDelete();

            $table->foreignId('guru_id')
                  ->constrained('gurus')
                  ->cascadeOnDelete();

            $table->timestamps();

            // 1 kelas hanya punya 1 wali kelas pada TA/Semester aktif
            $table->unique(['pengaturan_id', 'kelas_id'], 'wali_ta_kelas_unik');
            // 1 guru hanya bisa menjadi wali di 1 kelas pada TA/Semester aktif
            $table->unique(['pengaturan_id', 'guru_id'], 'wali_ta_guru_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wali_kelas');
    }
};