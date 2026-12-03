<?php

namespace App\Exports;

use App\Models\KelasPilihan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class NilaiPilihanExport implements Export, WithMultipleSheets
{
    public function __construct(
        protected KelasPilihan $kelasPilihan,
        protected Pengaturan $pengaturan,
        protected Collection $daftarTp,
        protected Collection $daftarSiswa,
        protected Collection $nilaiMap
    ) {}

    public function sheets(): array
    {
        return [
            new TujuanPembelajaranSheetExport($this->daftarTp),
            new NilaiSiswaSheetExport($this->daftarTp, $this->daftarSiswa, $this->nilaiMap),
        ];
    }
}