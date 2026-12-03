<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jurusans', function (Blueprint $table) {
            $table->id('jurusan_id'); // Primary Key custom
            $table->string('bidang_keahlian', 100); // Contoh: Teknologi Informasi
            $table->string('program_keahlian', 100); // Contoh: Pengembangan Perangkat Lunak dan Gim
            $table->string('konsentrasi_keahlian', 100); // Contoh: Rekayasa Perangkat Lunak
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jurusans');
    }
};
