<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PengaturanRapor extends Model
{
    protected $table = 'pengaturan_rapors';

    protected $fillable = [
        'pengaturan_id',
        'ukuran_kertas',
        'tempat_rapor',
        'tanggal_rapor',
        'nama_kapital',
    ];

    protected $casts = [
        'tanggal_rapor' => 'date',
        'nama_kapital'  => 'boolean',
    ];

    /**
     * Format nama murid sesuai pengaturan huruf besar/normal
     */
    public function formatNamaSiswa(?string $nama): string
    {
        if (!$nama) {
            return '-';
        }

        return $this->nama_kapital ? mb_strtoupper($nama, 'UTF-8') : $nama;
    }

    /**
     * Format tempat & tanggal pembagian rapor (contoh: Denpasar, 19 Desember 2026)
     */
    public function getTempatTanggalAttribute(): string
    {
        $tempat = $this->tempat_rapor ?: 'Denpasar';

        if (!$this->tanggal_rapor) {
            return $tempat . ', ....................';
        }

        $tanggalIndo = Carbon::parse($this->tanggal_rapor)
            ->locale('id')
            ->translatedFormat('d F Y');

        return "{$tempat}, {$tanggalIndo}";
    }
}