<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kokurikuler_guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kokurikuler_id')
                ->constrained('kokurikulers')
                ->cascadeOnDelete();
            $table->foreignId('guru_id')
                ->constrained('gurus')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['kokurikuler_id', 'guru_id']);
        });

        // Migrasi data guru_id yang sudah ada ke tabel pivot kokurikuler_guru
        if (Schema::hasColumn('kokurikulers', 'guru_id')) {
            $existing = DB::table('kokurikulers')
                ->whereNotNull('guru_id')
                ->select('id', 'guru_id')
                ->get();

            $now = now();
            foreach ($existing as $row) {
                DB::table('kokurikuler_guru')->insertOrIgnore([
                    'kokurikuler_id' => $row->id,
                    'guru_id'        => $row->guru_id,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kokurikuler_guru');
    }
};