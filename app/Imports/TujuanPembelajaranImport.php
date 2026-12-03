<?php

namespace App\Imports;

use App\Models\TujuanPembelajaran;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class TujuanPembelajaranImport implements ToCollection, WithHeadingRow
{
    protected int $pengaturanId;
    protected int $guruId;
    protected int $mapelId;
    protected string $angkatan;

    public function __construct(int $pengaturanId, int $guruId, int $mapelId, string $angkatan)
    {
        $this->pengaturanId = $pengaturanId;
        $this->guruId       = $guruId;
        $this->mapelId      = $mapelId;
        $this->angkatan     = $angkatan;
    }

    public function collection(Collection $rows): void
    {
        $urutan = TujuanPembelajaran::where('pengaturan_id', $this->pengaturanId)
            ->where('guru_id', $this->guruId)
            ->where('mata_pelajaran_id', $this->mapelId)
            ->where('angkatan', $this->angkatan)
            ->max('urutan') ?? 0;

        foreach ($rows as $row) {
            if (empty($row['tujuan_pembelajaran'])) continue;

            $urutan++;
            $kodeTp = !empty($row['kode_tp']) ? trim((string) $row['kode_tp']) : 'TP ' . $urutan;

            TujuanPembelajaran::create([
                'pengaturan_id'     => $this->pengaturanId,
                'guru_id'           => $this->guruId,
                'mata_pelajaran_id' => $this->mapelId,
                'angkatan'          => $this->angkatan,
                'kode_tp'           => strip_tags($kodeTp),
                'lingkup_materi'    => !empty($row['lingkup_materi']) ? trim(strip_tags((string) $row['lingkup_materi'])) : null,
                'deskripsi_tp'      => trim(strip_tags((string) $row['tujuan_pembelajaran'])),
                'urutan'            => $urutan,
            ]);
        }
    }
}