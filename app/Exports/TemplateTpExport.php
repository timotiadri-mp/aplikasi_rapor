<?php

namespace App\Exports;

use App\Models\KelasPilihan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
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
            new NilaiPilihanSiswaSheet(
                $this->kelasPilihan,
                $this->pengaturan,
                $this->daftarTp,
                $this->daftarSiswa,
                $this->nilaiMap
            ),
            new NilaiPilihanTpSheet(
                $this->kelasPilihan,
                $this->pengaturan,
                $this->daftarTp
            ),
        ];
    }
}

class NilaiPilihanSiswaSheet implements Export, FromArray, WithTitle, WithStyles, ShouldAutoSize
{
    public function __construct(
        protected KelasPilihan $kelasPilihan,
        protected Pengaturan $pengaturan,
        protected Collection $daftarTp,
        protected Collection $daftarSiswa,
        protected Collection $nilaiMap
    ) {}

    public function title(): string
    {
        return 'Nilai Siswa';
    }

    public function array(): array
    {
        $namaMapel = $this->kelasPilihan->nama_mapel_pilihan
            ?: ($this->kelasPilihan->mataPelajaran->nama_mapel ?? '-');

        $rows = [
            ['TEMPLATE INPUT NILAI MATA PELAJARAN PILIHAN'],
            ['Kelas Pilihan', ': ' . $this->kelasPilihan->nama_kelas_pilihan . ' (Tingkat ' . $this->kelasPilihan->angkatan . ')'],
            ['Mata Pelajaran', ': ' . $namaMapel],
            ['Guru Pengampu', ': ' . ($this->kelasPilihan->guru->nama_lengkap ?? '-')],
            ['Tahun Pelajaran', ': ' . $this->pengaturan->tahun_ajaran . ' (Semester ' . $this->pengaturan->semester . ')'],
            [],
        ];

        $kodeTps = $this->daftarTp->isNotEmpty()
            ? $this->daftarTp->pluck('kode_tp')->toArray()
            : ['TP1', 'TP2', 'TP3'];

        $header = array_merge(['No', 'NIS', 'Nama Peserta Didik', 'Kelas Asal'], $kodeTps, ['SAS']);
        $rows[] = $header;

        foreach ($this->daftarSiswa as $idx => $anggota) {
            $siswa      = $anggota->siswa;
            $nilaiSiswa = $this->nilaiMap->get($siswa->id);
            $detailTps  = $nilaiSiswa ? $nilaiSiswa->detailTps->keyBy('tujuan_pembelajaran_id') : collect();

            $baris = [
                $idx + 1,
                $siswa->nis ?? '',
                $siswa->nama_lengkap ?? '-',
                $anggota->kelasAsal->nama_kelas ?? '-',
            ];

            if ($this->daftarTp->isNotEmpty()) {
                foreach ($this->daftarTp as $tp) {
                    $skor    = $detailTps->get($tp->id)?->nilai;
                    $baris[] = $skor !== null ? (float) $skor : '';
                }
            } else {
                foreach ($kodeTps as $unused) {
                    $baris[] = '';
                }
            }

            $baris[] = ($nilaiSiswa && $nilaiSiswa->nilai_sas !== null) ? (float) $nilaiSiswa->nilai_sas : '';
            $rows[]  = $baris;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastCol = $sheet->getHighestColumn();
        $lastRow = $sheet->getHighestRow();

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2:A5')->getFont()->setBold(true);

        $sheet->getStyle("A7:{$lastCol}7")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);

        if ($lastRow >= 7) {
            $sheet->getStyle("A7:{$lastCol}{$lastRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
            $sheet->getStyle("A8:B{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E8:{$lastCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }

        return [];
    }
}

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