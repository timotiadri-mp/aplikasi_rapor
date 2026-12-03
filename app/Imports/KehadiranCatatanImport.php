<?php

namespace App\Imports;

use App\Models\AnggotaKelas;
use App\Models\KehadiranCatatan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class KehadiranCatatanImport implements ToCollection, WithHeadingRow
{
    protected int $pengaturanId;
    protected int $kelasId;

    public function __construct(int $pengaturanId, int $kelasId)
    {
        $this->pengaturanId = $pengaturanId;
        $this->kelasId      = $kelasId;
    }

    public function collection(Collection $rows): void
    {
        $siswaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $this->kelasId)
            ->where('pengaturan_id', $this->pengaturanId)
            ->get()
            ->pluck('siswa')
            ->filter();

        $byNis  = $siswaList->filter(fn($s) => !empty($s->nis))->keyBy(fn($s) => trim((string) $s->nis));
        $byNama = $siswaList->keyBy(fn($s) => strtolower(trim((string) $s->nama_lengkap)));

        foreach ($rows as $row) {
            $nis  = isset($row['nis']) ? trim((string) $row['nis']) : '';
            $nama = isset($row['nama_peserta_didik']) ? strtolower(trim((string) $row['nama_peserta_didik'])) : '';

            $siswa = null;
            if ($nis !== '' && $byNis->has($nis)) {
                $siswa = $byNis->get($nis);
            } elseif ($nama !== '' && $byNama->has($nama)) {
                $siswa = $byNama->get($nama);
            }

            if (!$siswa) continue;

            $sakit   = isset($row['sakit']) && $row['sakit'] !== '' ? max(0, (int) $row['sakit']) : 0;
            $izin    = isset($row['izin']) && $row['izin'] !== '' ? max(0, (int) $row['izin']) : 0;
            $alpha   = isset($row['tanpa_keterangan']) && $row['tanpa_keterangan'] !== '' ? max(0, (int) $row['tanpa_keterangan']) : 0;
            $catatan = isset($row['catatan_wali_kelas']) ? trim(strip_tags((string) $row['catatan_wali_kelas'])) : null;

            KehadiranCatatan::updateOrCreate(
                [
                    'pengaturan_id' => $this->pengaturanId,
                    'kelas_id'      => $this->kelasId,
                    'siswa_id'      => $siswa->id,
                ],
                [
                    'sakit'              => $sakit,
                    'izin'               => $izin,
                    'tanpa_keterangan'   => $alpha,
                    'catatan_wali_kelas' => $catatan !== '' ? $catatan : null,
                ]
            );
        }
    }
}