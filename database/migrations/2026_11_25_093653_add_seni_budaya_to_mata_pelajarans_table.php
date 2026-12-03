<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE mata_pelajarans MODIFY COLUMN kelompok ENUM('Umum', 'Kejuruan', 'Muatan Lokal', 'Pilihan', 'Seni Budaya') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE mata_pelajarans MODIFY COLUMN kelompok ENUM('Umum', 'Kejuruan', 'Muatan Lokal', 'Pilihan') NOT NULL");
    }
};