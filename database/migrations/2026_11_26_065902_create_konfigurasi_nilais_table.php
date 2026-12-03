<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfigurasi_nilais', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id')->unique();
            $table->foreign('pengaturan_id')
                  ->references('pengaturan_id')
                  ->on('pengaturans')
                  ->cascadeOnDelete();

            $table->unsignedTinyInteger('bobot_sumatif')->default(60); // % Rata-rata Sumatif
            $table->unsignedTinyInteger('bobot_sas')->default(40);     // % SAS (Teori / Project)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('konfigurasi_nilais');
    }
};