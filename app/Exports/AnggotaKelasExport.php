<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnggotaKelasExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    ShouldAutoSize,
    WithStyles,
    WithCustomStartCell,
    WithColumnFormatting,
    WithEvents
{
    protected $kelas;
    protected $pengaturan;
    protected $anggota;
    protected string $waliKelasNama;
    protected int $rowNumber = 0;

    public function __construct($kelas, $pengaturan, Collection $anggota, string $waliKelasNama = '-')
    {
        $this->kelas         = $kelas;
        $this->pengaturan    = $pengaturan;
        $this->anggota       = $anggota;
        $this->waliKelasNama = $waliKelasNama;
    }

    public function collection(): Enumerable
    {
        return $this->anggota;
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama Lengkap',
            'L/P',
            'Agama',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Alamat',
            'No. HP',
            'Nama Ayah',
            'Nama Ibu',
            'Status Akhir',
        ];
    }

    public function map($ak): array
    {
        $this->rowNumber++;
        $siswa = $ak->siswa;

        $tanggalLahir = !empty($siswa?->tanggal_lahir)
            ? \Carbon\Carbon::parse($siswa->tanggal_lahir)->format('d-m-Y')
            : '-';

        return [
            $this->rowNumber,
            (string) ($siswa->nis ?? '-'),
            (string) ($siswa->nisn ?? '-'),
            $siswa->nama_lengkap ?? '-',
            $siswa->jenis_kelamin ?? '-',
            $siswa->agama ?? '-',
            $siswa->tempat_lahir ?? '-',
            $tanggalLahir,
            $siswa->alamat ?? '-',
            (string) ($siswa->no_hp ?? '-'),
            $siswa->nama_ayah ?? '-',
            $siswa->nama_ibu ?? '-',
            strtoupper((string) ($ak->status_akhir ?? 'PROSES')),
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
            'J' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            6 => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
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
                $sheet = $event->sheet->getDelegate();

                // Judul & Informasi Kelas di Baris 1 - 4
                $sheet->setCellValue('A1', 'DAFTAR ANGGOTA ROMBONGAN BELAJAR');
                $sheet->mergeCells('A1:M1');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

                $jurusan = $this->kelas->jurusan->konsentrasi_keahlian ?? '-';
                $ta      = ($this->pengaturan->tahun_ajaran ?? '-') . ' (' . ($this->pengaturan->semester ?? '-') . ')';

                $sheet->setCellValue('A2', 'Kelas / Jurusan : ' . ($this->kelas->nama_kelas ?? '-') . ' — ' . $jurusan);
                $sheet->mergeCells('A2:M2');

                $sheet->setCellValue('A3', 'Tahun Pelajaran : ' . $ta);
                $sheet->mergeCells('A3:M3');

                $sheet->setCellValue('A4', 'Wali Kelas      : ' . $this->waliKelasNama);
                $sheet->mergeCells('A4:M4');

                $sheet->getStyle('A2:A4')->getFont()->setBold(true)->setSize(10);

                // Styling tabel data (baris 6 sampai baris terakhir)
                $lastRow = 6 + $this->anggota->count();
                $sheet->getRowDimension(6)->setRowHeight(24);

                if ($lastRow >= 6) {
                    $sheet->getStyle("A6:M{$lastRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CBD5E1'],
                            ],
                        ],
                    ]);
                }

                if ($lastRow > 6) {
                    $sheet->getStyle("A7:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E7:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H7:H{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("M7:M{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
            },
        ];
    }
}