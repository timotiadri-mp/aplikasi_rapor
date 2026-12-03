<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_kokurikulers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kokurikuler_id')
                ->constrained('kokurikulers')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('kelas_id');
            $table->foreign('kelas_id')
                ->references('kelas_id')
                ->on('kelas')
                ->cascadeOnDelete();

            $table->foreignId('siswa_id')
                ->constrained('siswas')
                ->cascadeOnDelete();

            $table->text('deskripsi')->nullable();
            $table->timestamps();

            $table->unique(['kokurikuler_id', 'kelas_id', 'siswa_id'], 'kokurikuler_kelas_siswa_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_kokurikulers');
    }
};
