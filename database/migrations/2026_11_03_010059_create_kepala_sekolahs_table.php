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
        Schema::create('kepala_sekolahs', function (Blueprint $table) {
            $table->id('kepalasekolah_id'); // Primary Key custom
            $table->string('nama', 100);
            $table->string('nip', 30)->unique()->nullable(); // Nullable jika sekolah swasta/belum PNS
            $table->text('alamat')->nullable();
            $table->string('jenis_kelamin', 10)->nullable();
            $table->string('agama', 20)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('email', 100)->unique();
            $table->string('no_tlp', 20)->nullable();
            $table->string('foto', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kepala_sekolahs');
    }
};
