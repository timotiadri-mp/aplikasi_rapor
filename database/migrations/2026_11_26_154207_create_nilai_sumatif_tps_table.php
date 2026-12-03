<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nilai_sumatif_tps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nilai_siswa_id')
                  ->constrained('nilai_siswas')
                  ->cascadeOnDelete();
            $table->foreignId('tujuan_pembelajaran_id')
                  ->constrained('tujuan_pembelajarans')
                  ->cascadeOnDelete();

            $table->decimal('nilai', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['nilai_siswa_id', 'tujuan_pembelajaran_id'], 'nilai_siswa_tp_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nilai_sumatif_tps');
    }
};