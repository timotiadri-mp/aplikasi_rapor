<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TemplateGuruExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'nip',
            'nama_lengkap',
            'jenis_kelamin',
            'tanggal_lahir',
            'alamat',
            'no_telp',
            'email',
            'status_guru',
        ];
    }

    public function array(): array
    {
        return [
            ['198504122010011005', 'I Made Sudarma, S.Pd.', 'L', '1985-04-12', 'Jl. Raya Denpasar No. 10', '081234567890', 'sudarma@sekolah.sch.id', 'Tetap'],
            ['', 'Ni Luh Putu Sari, S.Kom.', 'P', '1994-08-21', 'Jl. Gatot Subroto No. 5', '081987654321', 'sari@sekolah.sch.id', 'Honor'],
        ];
    }
}