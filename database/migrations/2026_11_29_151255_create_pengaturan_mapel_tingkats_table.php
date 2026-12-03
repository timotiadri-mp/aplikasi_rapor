<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_mapel_tingkats', function (Blueprint $table) {
            $table->id();
            $table->string('tingkat', 10); // X, XI, XII
            $table->unsignedBigInteger('mata_pelajaran_id');
            $table->unsignedInteger('no_urut')->default(99);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['tingkat', 'mata_pelajaran_id'], 'unik_tingkat_mapel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_mapel_tingkats');
    }
};