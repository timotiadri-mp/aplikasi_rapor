<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup';

    protected $description = 'Membuat file backup database (.sql) ke folder storage/app/backups';

    public function handle(): int
    {
        $connection = config('database.default');
        $dbName     = config("database.connections.{$connection}.database");

        if (!$dbName) {
            $this->error('Nama database tidak ditemukan pada konfigurasi .env.');
            return self::FAILURE;
        }

        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);

        $fileName = 'backup_' . $dbName . '_' . now()->format('Y-m-d_His') . '.sql';
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $fileName;

        $handle = fopen($filePath, 'w');
        if (!$handle) {
            $this->error("Gagal membuat file backup di: {$filePath}");
            return self::FAILURE;
        }

        $this->info("Memulai proses backup database [{$dbName}]...");

        $pdo    = DB::connection()->getPdo();
        $tables = DB::select('SHOW TABLES');

        fwrite($handle, "-- Backup Database: {$dbName}\n");
        fwrite($handle, "-- Waktu Backup   : " . now()->format('Y-m-d H:i:s') . "\n\n");
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
        fwrite($handle, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n\n");

        foreach ($tables as $tableObj) {
            $tableArr  = (array) $tableObj;
            $tableName = reset($tableArr);

            $createObj = DB::selectOne("SHOW CREATE TABLE `{$tableName}`");
            $createArr = (array) $createObj;
            $createSql = end($createArr);

            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "-- Struktur tabel `{$tableName}`\n");
            fwrite($handle, "-- --------------------------------------------------------\n");
            fwrite($handle, "DROP TABLE IF EXISTS `{$tableName}`;\n");
            fwrite($handle, $createSql . ";\n\n");

            $hasData = false;
            foreach (DB::table($tableName)->cursor() as $row) {
                $rowArray = (array) $row;

                if (!$hasData) {
                    $columns = array_map(fn($col) => "`{$col}`", array_keys($rowArray));
                    fwrite($handle, "-- Data untuk tabel `{$tableName}`\n");
                    $hasData = true;
                }

                $values = [];
                foreach ($rowArray as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } elseif (is_int($value) || is_float($value)) {
                        $values[] = $value;
                    } else {
                        $values[] = $pdo->quote((string) $value);
                    }
                }

                fwrite(
                    $handle,
                    "INSERT INTO `{$tableName}` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n"
                );
            }

            if ($hasData) {
                fwrite($handle, "\n");
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        $sizeKb = round(filesize($filePath) / 1024, 2);
        $this->info("Backup berhasil disimpan!");
        $this->line("Lokasi file : {$filePath} ({$sizeKb} KB)");

        return self::SUCCESS;
    }
}