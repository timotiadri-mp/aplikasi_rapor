<?php

namespace App\Exports;

use App\Models\Kelas;
use App\Models\Pengaturan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapPeringkatExport implements FromArray, ShouldAutoSize, WithStyles, WithEvents
{
    protected array $barisSiswa;
    protected Kelas $kelas;
    protected Pengaturan $pengaturan;
    protected $waliKelas;

    public function __construct(array $barisSiswa, Kelas $kelas, Pengaturan $pengaturan, $waliKelas = null)
    {
        $this->barisSiswa = $barisSiswa;
        $this->kelas      = $kelas;
        $this->pengaturan = $pengaturan;
        $this->waliKelas  = $waliKelas;
    }

    public function array(): array
    {
        $namaWali = $this->waliKelas?->guru?->nama_lengkap ?? '-';

        $rows = [
            ['REKAPITULASI PERINGKAT PESERTA DIDIK'],
            ['Kelas: ' . $this->kelas->nama_kelas . ' | Tahun Ajaran: ' . $this->pengaturan->tahun_ajaran . ' (' . $this->pengaturan->semester . ')'],
            ['Wali Kelas: ' . $namaWali],
            [''],
            [
                'No',
                'Nama Peserta Didik',
                'NIS',
                'Jenis Kelamin',
                'Total Nilai',
                'Nilai Rata-Rata',
                'Peringkat',
            ],
        ];

        foreach ($this->barisSiswa as $idx => $item) {
            $siswa = $item['siswa'];
            $jk    = $siswa->jenis_kelamin === 'L'
                ? 'Laki-laki'
                : ($siswa->jenis_kelamin === 'P' ? 'Perempuan' : '-');

            $rows[] = [
                $idx + 1,
                $siswa->nama_lengkap,
                $siswa->nis ?? '-',
                $jk,
                $item['jumlah_nilai'],
                number_format((float) $item['rata_rata'], 2, '.', ''),
                $item['peringkat'],
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 13]],
            2 => ['font' => ['bold' => true, 'size' => 10]],
            3 => ['font' => ['italic' => true, 'size' => 10]],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E3A8A'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet      = $event->sheet->getDelegate();
                $totalRows  = count($this->barisSiswa) + 5;

                $sheet->mergeCells('A1:G1');
                $sheet->mergeCells('A2:G2');
                $sheet->mergeCells('A3:G3');

                if ($totalRows >= 5) {
                    $sheet->getStyle("A5:G{$totalRows}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);

                    $sheet->getStyle("A6:A{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C6:G{$totalRows}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}