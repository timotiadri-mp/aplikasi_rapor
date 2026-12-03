<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kokurikulers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pengaturan_id');
            $table->foreign('pengaturan_id')
                ->references('pengaturan_id')
                ->on('pengaturans')
                ->cascadeOnDelete();

            $table->string('kode_kegiatan', 50)->nullable(); // Contoh: KOKURIKULER 1
            $table->string('nama_kegiatan', 200);            // Contoh: Gerakan Sekolah Sehat
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kokurikulers');
    }
};
