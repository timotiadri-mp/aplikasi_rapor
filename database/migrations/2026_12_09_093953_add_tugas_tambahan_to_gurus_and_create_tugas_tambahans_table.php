<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom tugas_tambahan pada tabel gurus
        Schema::table('gurus', function (Blueprint $table) {
            if (!Schema::hasColumn('gurus', 'tugas_tambahan')) {
                $table->string('tugas_tambahan', 255)->nullable()->after('nama_lengkap');
            }
        });

        // 2. Buat tabel master tugas_tambahans (bisa diinput banyak jenis jabatan/tugas)
        Schema::create('tugas_tambahans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tugas', 150);
            $table->string('kode_tugas', 50)->nullable();
            $table->json('hak_akses_modul')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 3. Tabel pivot agar 1 guru bisa memiliki banyak tugas tambahan sekaligus
        Schema::create('guru_tugas_tambahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
            $table->foreignId('tugas_tambahan_id')->constrained('tugas_tambahans')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['guru_id', 'tugas_tambahan_id'], 'guru_tugas_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_tugas_tambahan');
        Schema::dropIfExists('tugas_tambahans');

        Schema::table('gurus', function (Blueprint $table) {
            if (Schema::hasColumn('gurus', 'tugas_tambahan')) {
                $table->dropColumn('tugas_tambahan');
            }
        });
    }
};