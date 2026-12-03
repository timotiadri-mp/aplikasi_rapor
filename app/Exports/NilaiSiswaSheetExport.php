<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NilaiSiswaSheetExport implements FromArray, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(
        protected Collection $daftarTp,
        protected Collection $daftarSiswa,
        protected Collection $nilaiMap
    ) {}

    public function title(): string
    {
        return 'Input_Nilai';
    }

    public function headings(): array
    {
        $headers = ['No', 'NIS', 'Nama Peserta Didik'];

        if ($this->daftarTp->isNotEmpty()) {
            foreach ($this->daftarTp as $idx => $tp) {
                $headers[] = $tp->kode_tp ?: 'TP ' . ($idx + 1);
            }
        } else {
            for ($i = 1; $i <= 3; $i++) {
                $headers[] = 'TP ' . $i;
            }
        }

        $headers[] = 'Nilai SAS';
        return $headers;
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->daftarSiswa as $idx => $ak) {
            $siswa    = $ak->siswa;
            $nilai    = $this->nilaiMap->get($siswa->id);
            $tpValues = $nilai ? $nilai->detailTps->pluck('nilai', 'tujuan_pembelajaran_id') : collect();

            $line = [
                $idx + 1,
                $siswa->nis ? "'" . $siswa->nis : '',
                $siswa->nama_lengkap,
            ];

            if ($this->daftarTp->isNotEmpty()) {
                foreach ($this->daftarTp as $tp) {
                    $val = $tpValues->get($tp->id);
                    $line[] = $val !== null ? (float) $val : '';
                }
            } else {
                for ($i = 1; $i <= 3; $i++) {
                    $line[] = '';
                }
            }

            $line[] = ($nilai && $nilai->nilai_sas !== null) ? (float) $nilai->nilai_sas : '';
            $rows[] = $line;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '15803D']],
            ],
        ];
    }
}
