<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sekolah extends Model
{
    protected $table = 'sekolahs';
    protected $primaryKey = 'sekolah_id';

    // Keamanan Mass Assignment: Hanya kolom ini yang diizinkan masuk ke database
    protected $fillable = [
        'nama_sekolah',
        'npsn',
        'alamat',
        'kode_pos',
        'telepon',
        'kelurahan',
        'kecamatan',
        'kabupaten_kota',
        'provinsi',
        'website',
        'email',
        'kurikulum',
        'akreditasi',
        'logo',
        'kepalasekolah_id',
    ];

    // Relasi 1:1 ke Kepala Sekolah
    public function kepalaSekolah()
    {
        return $this->belongsTo(KepalaSekolah::class, 'kepalasekolah_id', 'kepalasekolah_id');
    }
}