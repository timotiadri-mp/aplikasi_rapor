<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TemplateSiswaExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['nis', 'nisn', 'nama', 'jenis_kelamin','tanggal_masuk'];
    }

    public function array(): array
    {
        return [
            ['1001', '0012345678', 'Budi Santoso', 'L', '2026-07-13'],
            ['1002', '0023456789', 'Siti Aminah', 'P', '2023-07-13'],
        ];
    }
}