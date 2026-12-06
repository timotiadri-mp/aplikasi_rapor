<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class TemplateSiswaExport implements FromArray, WithHeadings, WithEvents, ShouldAutoSize
{
    public function headings(): array
    {
        return ['nis', 'nisn', 'nama', 'jenis_kelamin', 'agama', 'tanggal_masuk'];
    }

    public function array(): array
    {
        return [
            ['1001', '0012345678', 'Budi Santoso', 'L', 'Islam', '2026-07-13'],
            ['1002', '0023456789', 'Ni Luh Putu Sari', 'P', 'Hindu', '2023-07-13'],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $pilihanAgama = '"Islam,Protestan,Katolik,Hindu,Buddha,Konghucu"';

                for ($row = 2; $row <= 500; $row++) {
                    $validation = $sheet->getCell("E{$row}")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setFormula1($pilihanAgama);
                }
            },
        ];
    }
}
