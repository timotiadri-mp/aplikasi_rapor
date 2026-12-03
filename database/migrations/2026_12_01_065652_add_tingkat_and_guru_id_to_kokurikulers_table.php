<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kokurikulers', function (Blueprint $table) {
            if (!Schema::hasColumn('kokurikulers', 'tingkat')) {
                $table->string('tingkat', 10)->nullable()->after('nama_kegiatan');
            }
            if (!Schema::hasColumn('kokurikulers', 'guru_id')) {
                $table->foreignId('guru_id')
                    ->nullable()
                    ->after('tingkat')
                    ->constrained('gurus')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('kokurikulers', function (Blueprint $table) {
            if (Schema::hasColumn('kokurikulers', 'guru_id')) {
                $table->dropForeign(['guru_id']);
                $table->dropColumn('guru_id');
            }
            if (Schema::hasColumn('kokurikulers', 'tingkat')) {
                $table->dropColumn('tingkat');
            }
        });
    }
};