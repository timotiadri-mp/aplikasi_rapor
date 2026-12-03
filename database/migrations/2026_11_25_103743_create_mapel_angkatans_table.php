<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel_angkatans', function (Blueprint $table) {
            $table->id();
            $table->enum('angkatan', ['X', 'XI', 'XII']);
            $table->foreignId('mata_pelajaran_id')
                  ->constrained('mata_pelajarans')
                  ->cascadeOnDelete();
            $table->timestamps();

            // Mencegah 1 mapel didaftarkan dua kali di angkatan yang sama
            $table->unique(['angkatan', 'mata_pelajaran_id'], 'angkatan_mapel_unik');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel_angkatans');
    }
};