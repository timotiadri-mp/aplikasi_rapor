<?php

namespace App\Exports;

use App\Models\AnggotaKelas;
use App\Models\KehadiranCatatan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TemplateKehadiranExport implements FromArray, WithHeadings
{
    protected int $pengaturanId;
    protected int $kelasId;

    public function __construct(int $pengaturanId, int$kelasId)
    {
        $this->pengaturanId =$pengaturanId;
        $this->kelasId      =$kelasId;
    }

    public function headings(): array
    {
        return [
            'no',
            'nis',
            'nama_peserta_didik',
            'sakit',
            'izin',
            'tanpa_keterangan',
            'catatan_wali_kelas',
        ];
    }

    public function array(): array
    {
        $anggotaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $this->kelasId)
            ->where('pengaturan_id', $this->pengaturanId)
            ->get()
            ->filter(fn($ak) =>$ak->siswa !== null)
            ->sortBy(fn($ak) =>$ak->siswa->nama_lengkap)
            ->values();

        $existing = KehadiranCatatan::where('pengaturan_id',$this->pengaturanId)
            ->where('kelas_id', $this->kelasId)
            ->get()
            ->keyBy('siswa_id');

        $rows = [];
        foreach ($anggotaList as $idx =>$ak) {
            $siswa =$ak->siswa;
            $data  = $existing->get($siswa->id);

            $rows[] = [
                $idx + 1,$siswa->nis ?? '',
                $siswa->nama_lengkap,
                $data ? $data->sakit : 0,
                $data ? $data->izin : 0,
                $data ? $data->tanpa_keterangan : 0,
                $data ? ($data->catatan_wali_kelas ?? '') : '',
            ];
        }

        return $rows;
    }
}