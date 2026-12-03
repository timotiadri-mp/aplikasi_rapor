<?php

namespace App\Exports;

use App\Models\Kelas;
use App\Models\Pengaturan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LegerExport implements FromArray, WithHeadings, WithTitle, WithStyles, ShouldAutoSize
{
    protected array $leger;
    protected Kelas $kelas;
    protected Pengaturan $pengaturan;

    public function __construct(array $leger, Kelas $kelas, Pengaturan $pengaturan)
    {
        $this->leger      = $leger;
        $this->kelas      = $kelas;
        $this->pengaturan = $pengaturan;
    }

    public function title(): string
    {
        return substr('Leger ' . $this->kelas->nama_kelas, 0, 31);
    }

    public function headings(): array
    {
        $headers = ['No', 'NIS', 'Nama Peserta Didik'];

        foreach ($this->leger['daftar_mapel'] as $mp) {
            $headers[] = $mp->kode_mapel . ' (Nilai)';
            $headers[] = $mp->kode_mapel . ' (Deskripsi)';
        }

        return array_merge($headers, [
            'Jumlah Nilai',
            'Rata-rata',
            'Peringkat',
            'Kokurikuler',
            'Ekstrakurikuler',
            'Prestasi',
            'Sakit',
            'Izin',
            'Tanpa Ket.',
            'Catatan Wali Kelas',
        ]);
    }

    public function array(): array
    {
        $rows = [];

        foreach ($this->leger['baris_siswa'] as $idx => $row) {
            $siswa = $row['siswa'];
            $line  = [
                $idx + 1,
                $siswa->nis ? "'" . $siswa->nis : '-',
                $siswa->nama_lengkap,
            ];

            foreach ($this->leger['daftar_mapel'] as $mp) {
                $n = $row['nilai'][$mp->id] ?? null;
                $line[] = $n ? $n['nilai_akhir'] : '-';
                $line[] = $n && $n['deskripsi'] !== '' ? $n['deskripsi'] : '-';
            }

            // Format Kokurikuler
            $teksKoku = $row['kokurikuler']->map(function ($k) {
                $tema = $k->kokurikuler->tema ?? $k->kokurikuler->nama_kegiatan ?? 'Kokurikuler';
                return $tema . ': ' . ($k->deskripsi ?? '-');
            })->implode("\n");

            // Format Ekstrakurikuler
            $teksEkstra = $row['ekstra']->map(function ($e) {
                $nama = $e->ekstrakurikuler->nama_ekstra ?? '-';
                $ket  = $e->keterangan ? ' - ' . $e->keterangan : '';
                return "{$nama} ({$e->predikat}){$ket}";
            })->implode("\n");

            // Format Prestasi
            $teksPrestasi = $row['prestasi']->map(function ($p) {
                return "{$p->hasil} {$p->jenis_lomba} Tk. {$p->tingkat} ({$p->penyelenggara})";
            })->implode("\n");

            $hadir = $row['kehadiran'];

            $line[] = $row['jumlah_nilai'];
            $line[] = $row['rata_rata'];
            $line[] = $row['peringkat'];
            $line[] = $teksKoku !== '' ? $teksKoku : '-';
            $line[] = $teksEkstra !== '' ? $teksEkstra : '-';
            $line[] = $teksPrestasi !== '' ? $teksPrestasi : '-';
            $line[] = $hadir ? $hadir->sakit : 0;
            $line[] = $hadir ? $hadir->izin : 0;
            $line[] = $hadir ? $hadir->tanpa_keterangan : 0;
            $line[] = $hadir && $hadir->catatan_wali_kelas ? $hadir->catatan_wali_kelas : '-';

            $rows[] = $line;
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle($sheet->calculateWorksheetDimension())
              ->getAlignment()
              ->setVertical(Alignment::VERTICAL_TOP)
              ->setWrapText(true);

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => 'solid',
                    'startColor' => ['rgb' => '1E3A8A'],
                ],
            ],
        ];
    }
}