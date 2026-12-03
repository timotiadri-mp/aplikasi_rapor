<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nilai_siswas', function (Blueprint $table) {
            if (!Schema::hasColumn('nilai_siswas', 'is_validated')) {
                $table->boolean('is_validated')->default(false)->after('deskripsi_terendah');
            }
            if (!Schema::hasColumn('nilai_siswas', 'validated_at')) {
                $table->timestamp('validated_at')->nullable()->after('is_validated');
            }
            if (!Schema::hasColumn('nilai_siswas', 'validated_by')) {
                $table->foreignId('validated_by')
                    ->nullable()
                    ->after('validated_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('nilai_siswas', function (Blueprint $table) {
            if (Schema::hasColumn('nilai_siswas', 'validated_by')) {
                $table->dropForeign(['validated_by']);
                $table->dropColumn('validated_by');
            }
            if (Schema::hasColumn('nilai_siswas', 'validated_at')) {
                $table->dropColumn('validated_at');
            }
            if (Schema::hasColumn('nilai_siswas', 'is_validated')) {
                $table->dropColumn('is_validated');
            }
        });
    }
};