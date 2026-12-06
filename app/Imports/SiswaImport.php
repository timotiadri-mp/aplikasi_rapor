<?php

namespace App\Imports;

use App\Models\Siswa;
use App\Models\Pengaturan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class SiswaImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first() ?? Pengaturan::first();
        $pengaturanId = $pengaturanAktif ? $pengaturanAktif->pengaturan_id : null;

        $mapAgama = [
            'islam'     => 'Islam',
            'protestan' => 'Protestan',
            'kristen'   => 'Protestan',
            'katolik'   => 'Katolik',
            'katholik'  => 'Katolik',
            'hindu'     => 'Hindu',
            'buddha'    => 'Buddha',
            'budha'     => 'Buddha',
            'konghucu'  => 'Konghucu',
            'khonghucu' => 'Konghucu',
        ];

        foreach ($rows as $row) {
            if (empty($row['nama'])) {
                continue;
            }

            $nis  = isset($row['nis']) && trim((string) $row['nis']) !== '' ? trim((string) $row['nis']) : null;
            $nisn = isset($row['nisn']) && trim((string) $row['nisn']) !== '' ? trim((string) $row['nisn']) : null;

            $siswa = null;
            if ($nis) {
                $siswa = Siswa::where('nis', $nis)->first();
            }
            if (!$siswa && $nisn) {
                $siswa = Siswa::where('nisn', $nisn)->first();
            }

            $jk = strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L')));
            if (!in_array($jk, ['L', 'P'])) {
                $jk = 'L';
            }

            // Normalisasi kolom agama agar sesuai pilihan di form aplikasi
            $rawAgama = isset($row['agama']) ? trim((string) $row['agama']) : '';
            $agama = $rawAgama !== '' ? ($mapAgama[strtolower($rawAgama)] ?? null) : null;

            // Logika Format Tanggal Masuk
            $tanggalMasuk = Carbon::now()->format('Y-m-d');
            if (!empty($row['tanggal_masuk'])) {
                try {
                    if (is_numeric($row['tanggal_masuk'])) {
                        $tanggalMasuk = Date::excelToDateTimeObject($row['tanggal_masuk'])->format('Y-m-d');
                    } else {
                        $tanggalMasuk = Carbon::parse($row['tanggal_masuk'])->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    $tanggalMasuk = Carbon::now()->format('Y-m-d');
                }
            }

            if ($siswa) {
                $siswa->update([
                    'nama_lengkap'  => trim((string) $row['nama']),
                    'jenis_kelamin' => $jk,
                    'agama'         => $agama ?? $siswa->agama,
                    'tanggal_masuk' => $tanggalMasuk,
                ]);
            } else {
                Siswa::create([
                    'nis'           => $nis,
                    'nisn'          => $nisn,
                    'nama_lengkap'  => trim((string) $row['nama']),
                    'jenis_kelamin' => $jk,
                    'agama'         => $agama,
                    'tanggal_masuk' => $tanggalMasuk,
                    'pengaturan_id' => $pengaturanId,
                    'status_siswa'  => 'aktif',
                ]);
            }
        }
    }
}
