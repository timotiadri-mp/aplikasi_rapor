<?php

namespace App\Exports;

use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class NilaiSiswaExport implements Export, WithMultipleSheets
{
    public function __construct(
        protected Pembelajaran $pembelajaran,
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