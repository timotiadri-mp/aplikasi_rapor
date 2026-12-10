<?php

namespace App\Exports;

use App\Models\AnggotaKelas;
use App\Models\KelasPilihan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NilaiPilihanExport implements Export, WithMultipleSheets
{
    protected KelasPilihan $kelasPilihan;
    protected Pengaturan $pengaturan;
    protected Collection $daftarTp;
    protected Collection $daftarSiswa;
    protected Collection $nilaiMap;

    public function __construct(
        KelasPilihan $kelasPilihan,
        Pengaturan $pengaturan,
        Collection $daftarTp,
        Collection $daftarSiswa,
        Collection $nilaiMap
    ) {
        $this->kelasPilihan = $kelasPilihan;
        $this->pengaturan   = $pengaturan;
        $this->daftarTp     = $daftarTp;
        $this->daftarSiswa  = $daftarSiswa;
        $this->nilaiMap     = $nilaiMap;
    }

    public function sheets(): array
    {
        return [
            // Sheet 1: Tujuan Pembelajaran
            new NilaiPilihanTpSheetExport($this->kelasPilihan, $this->daftarTp),
            // Sheet 2: nilai_siswa
            new NilaiPilihanSiswaSheetExport(
                $this->kelasPilihan,
                $this->pengaturan,
                $this->daftarTp,
                $this->daftarSiswa,
                $this->nilaiMap
            ),
        ];
    }
}

class NilaiPilihanTpSheetExport implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    protected KelasPilihan $kelasPilihan;
    protected Collection $daftarTp;

    public function __construct(KelasPilihan $kelasPilihan, Collection $daftarTp)
    {
        $this->kelasPilihan = $kelasPilihan;
        $this->daftarTp     = $daftarTp;
    }

    public function title(): string
    {
        return 'Tujuan Pembelajaran';
    }

    public function array(): array
    {
        $namaMapel = $this->kelasPilihan->nama_mapel_pilihan
            ?: ($this->kelasPilihan->mataPelajaran->nama_mapel ?? 'Mata Pelajaran Pilihan');

        $rows = [
            ['DAFTAR LINGKUP MATERI & TUJUAN PEMBELAJARAN (TP)'],
            ['Mata Pelajaran', ': ' . $namaMapel . ' (Tingkat ' . ($this->kelasPilihan->angkatan ?? '-') . ')'],
            ['Catatan', ': Kode TP di sheet ini harus sama dengan header kolom TP pada sheet "nilai_siswa".'],
            ['Kode TP', 'Lingkup Materi', 'Deskripsi Tujuan Pembelajaran'],
        ];

        if ($this->daftarTp->isEmpty()) {
            $rows[] = ['TP 1', '', ''];
            $rows[] = ['TP 2', '', ''];
        } else {
            foreach ($this->daftarTp as $tp) {
                $rows[] = [
                    $tp->kode_tp,
                    $tp->lingkup_materi ?? '',
                    $tp->deskripsi_tp ?? '',
                ];
            }
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        return [
            'A' => 16,
            'B' => 32,
            'C' => 75,
        ];
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastRow = max(5, $sheet->getHighestRow());

        $sheet->mergeCells('A1:C1');
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(4)->setRowHeight(26);

        // Border seluruh tabel mulai baris header (Row 4) hingga baris terakhir
        $sheet->getStyle("A4:C{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        // Rata tengah untuk kolom Kode TP pada baris data
        if ($lastRow >= 5) {
            $sheet->getStyle("A5:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F172A']],
            ],
            'A2:A3' => [
                'font' => ['bold' => true, 'size' => 10],
            ],
            // Background warna header tepat pada baris 4 (Kode TP | Lingkup Materi | Deskripsi)
            'A4:C4' => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0F766E'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
            "A5:C{$lastRow}" => [
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }
}

class NilaiPilihanSiswaSheetExport implements FromArray, WithTitle, WithStyles, WithColumnWidths
{
    protected KelasPilihan $kelasPilihan;
    protected Pengaturan $pengaturan;
    protected Collection $daftarTp;
    protected Collection $daftarSiswa;
    protected Collection $nilaiMap;

    public function __construct(
        KelasPilihan $kelasPilihan,
        Pengaturan $pengaturan,
        Collection $daftarTp,
        Collection $daftarSiswa,
        Collection $nilaiMap
    ) {
        $this->kelasPilihan = $kelasPilihan;
        $this->pengaturan   = $pengaturan;
        $this->daftarTp     = $daftarTp;
        $this->daftarSiswa  = $daftarSiswa;
        $this->nilaiMap     = $nilaiMap;
    }

    public function title(): string
    {
        return 'nilai_siswa';
    }

    public function array(): array
    {
        $namaMapel = $this->kelasPilihan->nama_mapel_pilihan
            ?: ($this->kelasPilihan->mataPelajaran->nama_mapel ?? 'Mata Pelajaran Pilihan');
        $namaGuru  = $this->kelasPilihan->guru->nama_lengkap ?? '-';

        // Siapkan kolom header TP
        $tpList   = $this->daftarTp->isNotEmpty()
            ? $this->daftarTp
            : collect([(object) ['id' => null, 'kode_tp' => 'TP 1'], (object) ['id' => null, 'kode_tp' => 'TP 2']]);
        $tpCodes  = $tpList->pluck('kode_tp')->toArray();

        $headers = array_merge(
            ['No', 'NIS', 'Nama Peserta Didik', 'Kelas Asal'],
            $tpCodes,
            ['SAS']
        );

        $rows = [
            ['TEMPLATE INPUT NILAI MATA PELAJARAN PILIHAN'],
            ['Kelas Pilihan', ': ' . $this->kelasPilihan->nama_kelas_pilihan . ' (Tingkat ' . ($this->kelasPilihan->angkatan ?? '-') . ')'],
            ['Mata Pelajaran', ': ' . $namaMapel],
            ['Guru Pengampu', ': ' . $namaGuru],
            ['Tahun Pelajaran', ': ' . $this->pengaturan->tahun_ajaran . ' (Semester ' . $this->pengaturan->semester . ')'],
            $headers,
        ];

        // Peta kelas asal siswa pada Tahun Pelajaran aktif
        $siswaIds = $this->daftarSiswa
            ->map(fn($item) => ($item->siswa ?? $item)->id ?? null)
            ->filter()
            ->values()
            ->toArray();

        $kelasAsalMap = AnggotaKelas::with('kelas')
            ->where('pengaturan_id', $this->pengaturan->pengaturan_id)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->mapWithKeys(fn($ak) => [$ak->siswa_id => $ak->kelas->nama_kelas ?? '-']);

        foreach ($this->daftarSiswa as $idx => $item) {
            $siswa = $item->siswa ?? $item;
            if (!$siswa) {
                continue;
            }

            $kelasAsal = $item->kelasAsal->nama_kelas
                ?? $item->kelas->nama_kelas
                ?? ($kelasAsalMap[$siswa->id] ?? '-');

            $nilaiObj  = $this->nilaiMap->get($siswa->id);
            $detailTps = $nilaiObj ? $nilaiObj->detailTps->keyBy('tujuan_pembelajaran_id') : collect();

            $row = [
                $idx + 1,
                $siswa->nis ?? '-',
                $siswa->nama_lengkap,
                $kelasAsal,
            ];

            foreach ($tpList as $tp) {
                $skor  = ($tp->id && $detailTps->has($tp->id)) ? $detailTps->get($tp->id)->nilai : null;
                $row[] = $skor !== null ? (float) $skor : null;
            }

            $row[]  = ($nilaiObj && $nilaiObj->nilai_sas !== null) ? (float) $nilaiObj->nilai_sas : null;
            $rows[] = $row;
        }

        return $rows;
    }

    public function columnWidths(): array
    {
        $jumlahTp    = max(2, $this->daftarTp->count());
        $totalKolom  = 5 + $jumlahTp; // No, NIS, Nama, Kelas Asal, [TP...], SAS
        $widths      = [
            'A' => 6,
            'B' => 15,
            'C' => 34,
            'D' => 18,
        ];

        for ($col = 5; $col <= $totalKolom; $col++) {
            $colLetter          = Coordinate::stringFromColumnIndex($col);
            $widths[$colLetter] = 11;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastRow       = max(6, $sheet->getHighestRow());
        $lastColIndex  = max(7, Coordinate::columnIndexFromString($sheet->getHighestColumn()));
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(6)->setRowHeight(26);

        // Border seluruh tabel mulai baris header (Row 6) hingga baris terakhir
        $sheet->getStyle("A6:{$lastColLetter}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        if ($lastRow >= 7) {
            $sheet->getStyle("A7:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D7:{$lastColLetter}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0F172A']],
            ],
            'A2:A5' => [
                'font' => ['bold' => true, 'size' => 10],
            ],
            // Background warna header tepat pada baris 6 (No | NIS | Nama | Kelas Asal | TP... | SAS)
            "A6:{$lastColLetter}6" => [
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
            "A7:{$lastColLetter}{$lastRow}" => [
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}