<?php

namespace App\Exports;

use App\Models\KelasPilihan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NilaiPilihanTpSheet implements Export, FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(
        protected KelasPilihan $kelasPilihan,
        protected Pengaturan $pengaturan,
        protected Collection $daftarTp
    ) {}

    public function title(): string
    {
        return 'Tujuan Pembelajaran';
    }

    public function array(): array
    {
        $namaMapel = $this->kelasPilihan->nama_mapel_pilihan
            ?: ($this->kelasPilihan->mataPelajaran->nama_mapel ?? '-');

        $rows = [
            ['DAFTAR LINGKUP MATERI & TUJUAN PEMBELAJARAN (TP)'],
            ['Mata Pelajaran', ': ' . $namaMapel . ' (Tingkat ' . $this->kelasPilihan->angkatan . ')'],
            ['Catatan', ': Kode TP di sheet ini harus sama dengan header kolom TP pada sheet "Nilai Siswa".'],
            [],
            ['Kode TP', 'Lingkup Materi', 'Deskripsi Tujuan Pembelajaran'],
        ];

        if ($this->daftarTp->isNotEmpty()) {
            foreach ($this->daftarTp as $tp) {
                $rows[] = [
                    $tp->kode_tp,
                    $tp->lingkup_materi ?? '',
                    $tp->deskripsi_tp,
                ];
            }
        } else {
            $rows[] = ['TP1', '', ''];
            $rows[] = ['TP2', '', ''];
            $rows[] = ['TP3', '', ''];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastRow = $sheet->getHighestRow();

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2:A3')->getFont()->setBold(true);

        $sheet->getStyle('A5:C5')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        if ($lastRow >= 5) {
            $sheet->getStyle("A5:C{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
            $sheet->getStyle("A6:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}