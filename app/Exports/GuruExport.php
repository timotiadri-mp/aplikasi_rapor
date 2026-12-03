<?php

namespace App\Exports;

use App\Models\Guru;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Enumerable;

class GuruExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected ?string $search;
    private int $no = 0;

    public function __construct(?string $search = null)
    {
        $this->search = $search;
    }

    public function collection(): Enumerable
    {
        return Guru::when($this->search, function ($query, $search) {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('nip', 'like', "%{$search}%");
            })
            ->orderBy('nama_lengkap', 'asc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'NIP / NUPTK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Email',
            'No. Telepon',
        ];
    }

    public function map($guru): array
    {
        $this->no++;

        return [
            $this->no,
            $guru->nip ? "'" . $guru->nip : '-', // Tanda kutip tunggal agar NIP panjang tidak berubah jadi format ilmiah di Excel
            $guru->nama_lengkap ?? '-',
            $guru->jenis_kelamin ?? '-',
            $guru->email ?? '-',
            $guru->no_telp ?? $guru->telepon ?? '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}