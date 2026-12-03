<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TujuanPembelajaranSheetExport implements FromArray, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(protected Collection $daftarTp) {}

    public function title(): string
    {
        return 'Lingkup_Materi_TP';
    }

    public function headings(): array
    {
        return ['Kode TP', 'Lingkup Materi', 'Deskripsi Tujuan Pembelajaran'];
    }

    public function array(): array
    {
        $rows = [];
        foreach ($this->daftarTp as $idx => $tp) {
            $rows[] = [
                $tp->kode_tp ?: 'TP ' . ($idx + 1),
                $tp->lingkup_materi ?? '',
                $tp->deskripsi_tp ?? $tp->desktripsi_tp ?? '',
            ];
        }

        if (empty($rows)) {
            for ($i = 1; $i <= 3; $i++) {
                $rows[] = ['TP ' . $i, '', ''];
            }
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E3A8A']],
            ],
        ];
    }
}
