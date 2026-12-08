<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Ubah sementara ke VARCHAR(30) agar konversi data lama berjalan aman
        DB::statement("ALTER TABLE `siswas` MODIFY `agama` VARCHAR(30) NULL");

        // 2. Perbarui data lama 'Kristen' menjadi 'Protestan'
        DB::statement("UPDATE `siswas` SET `agama` = 'Protestan' WHERE `agama` = 'Kristen'");

        // 3. Kunci kembali daftar ENUM dengan nilai 'Protestan'
        DB::statement("ALTER TABLE `siswas` MODIFY `agama` ENUM('Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu') NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `siswas` MODIFY `agama` VARCHAR(30) NULL");
        DB::statement("UPDATE `siswas` SET `agama` = 'Kristen' WHERE `agama` = 'Protestan'");
        DB::statement("ALTER TABLE `siswas` MODIFY `agama` ENUM('Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu') NULL");
    }
};