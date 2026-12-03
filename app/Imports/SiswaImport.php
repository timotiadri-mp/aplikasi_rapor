<?php

namespace App\Imports;

use App\Models\Siswa;
use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date; // Tambahkan ini untuk membaca format Date Excel

class SiswaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first() ?? Pengaturan::first();
        $pengaturanId = $pengaturanAktif ? $pengaturanAktif->pengaturan_id : null;

        foreach ($rows as $row) {
            if (empty($row['nama'])) continue;

            $nis  = isset($row['nis']) ? trim($row['nis']) : null;
            $nisn = isset($row['nisn']) ? trim($row['nisn']) : null;

            $siswa = null;
            if ($nis) {
                $siswa = Siswa::where('nis', $nis)->first();
            }
            if (!$siswa && $nisn) {
                $siswa = Siswa::where('nisn', $nisn)->first();
            }

            $jk = strtoupper(trim($row['jenis_kelamin'] ?? 'L'));
            if (!in_array($jk, ['L', 'P'])) $jk = 'L';

            // Logika Format Tanggal Masuk
            $tanggalMasuk = Carbon::now()->format('Y-m-d'); // Default hari ini jika kosong/gagal
            if (!empty($row['tanggal_masuk'])) {
                try {
                    // Cek jika format di Excel adalah format "Date" (angka seri numerik)
                    if (is_numeric($row['tanggal_masuk'])) {
                        $tanggalMasuk = Date::excelToDateTimeObject($row['tanggal_masuk'])->format('Y-m-d');
                    } else {
                        // Jika diketik manual sebagai Teks "YYYY-MM-DD"
                        $tanggalMasuk = Carbon::parse($row['tanggal_masuk'])->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    $tanggalMasuk = Carbon::now()->format('Y-m-d');
                }
            }

            if ($siswa) {
                // UPDATE (Tumpuk) data jika sudah ada
                $siswa->update([
                    'nama_lengkap'  => $row['nama'],
                    'jenis_kelamin' => $jk,
                    'tanggal_masuk' => $tanggalMasuk, // Ikut di-update
                ]);
            } else {
                // CREATE data baru jika belum ada
                Siswa::create([
                    'nis'           => $nis,
                    'nisn'          => $nisn,
                    'nama_lengkap'  => $row['nama'],
                    'jenis_kelamin' => $jk,
                    'agama' => $row['agama'] ?? null,
                    'tanggal_masuk' => $tanggalMasuk, // Simpan tanggal dari Excel
                    'pengaturan_id' => $pengaturanId,
                    'status_siswa'  => 'aktif'
                ]);
            }
        }
    }
}