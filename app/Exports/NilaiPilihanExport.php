<?php

namespace App\Exports;

use App\Models\KelasPilihan;
use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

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