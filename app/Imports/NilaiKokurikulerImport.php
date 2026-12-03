<?php

namespace App\Imports;

use App\Models\AnggotaKelas;
use App\Models\NilaiKokurikuler;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class NilaiKokurikulerImport implements ToCollection, WithHeadingRow
{
    protected int $pengaturanId;
    protected int $kokurikulerId;
    protected int $kelasId;

    public function __construct(int $pengaturanId, int $kokurikulerId, int $kelasId)
    {
        $this->pengaturanId  = $pengaturanId;
        $this->kokurikulerId = $kokurikulerId;
        $this->kelasId       = $kelasId;
    }

    public function collection(Collection $rows): void
    {
        // Ambil seluruh siswa di kelas ini pada TA aktif untuk pencocokan
        $siswaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $this->kelasId)
            ->where('pengaturan_id', $this->pengaturanId)
            ->get()
            ->pluck('siswa')
            ->filter();

        $byNis  = $siswaList->filter(fn($s) => !empty($s->nis))->keyBy(fn($s) => trim((string) $s->nis));
        $byNama = $siswaList->keyBy(fn($s) => strtolower(trim((string) $s->nama_lengkap)));

        foreach ($rows as $row) {
            $nis       = isset($row['nis']) ? trim((string) $row['nis']) : '';
            $nama      = isset($row['nama_peserta_didik']) ? strtolower(trim((string) $row['nama_peserta_didik'])) : '';
            $deskripsi = isset($row['deskripsi']) ? trim(strip_tags((string) $row['deskripsi'])) : '';

            if ($deskripsi === '') continue;

            $siswa = null;
            if ($nis !== '' && $byNis->has($nis)) {
                $siswa = $byNis->get($nis);
            } elseif ($nama !== '' && $byNama->has($nama)) {
                $siswa = $byNama->get($nama);
            }

            if ($siswa) {
                NilaiKokurikuler::updateOrCreate(
                    [
                        'kokurikuler_id' => $this->kokurikulerId,
                        'kelas_id'       => $this->kelasId,
                        'siswa_id'       => $siswa->id,
                    ],
                    [
                        'deskripsi' => $deskripsi,
                    ]
                );
            }
        }
    }
}