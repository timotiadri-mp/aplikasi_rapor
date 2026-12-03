<?php

namespace App\Exports;

use App\Models\AnggotaKelas;
use App\Models\NilaiKokurikuler;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TemplateKokurikulerExport implements FromArray, WithHeadings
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

    public function headings(): array
    {
        return [
            'no',
            'nis',
            'nama_peserta_didik',
            'deskripsi',
        ];
    }

    public function array(): array
    {
        $anggotaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $this->kelasId)
            ->where('pengaturan_id', $this->pengaturanId)
            ->get()
            ->filter(fn($ak) => $ak->siswa !== null)
            ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
            ->values();

        $existing = NilaiKokurikuler::where('kokurikuler_id', $this->kokurikulerId)
            ->where('kelas_id', $this->kelasId)
            ->pluck('deskripsi', 'siswa_id');

        $rows = [];
        foreach ($anggotaList as $idx => $ak) {
            $siswa  = $ak->siswa;
            $rows[] = [
                $idx + 1,
                $siswa->nis ?? '',
                $siswa->nama_lengkap,
                $existing->get($siswa->id, ''),
            ];
        }

        return $rows;
    }
}