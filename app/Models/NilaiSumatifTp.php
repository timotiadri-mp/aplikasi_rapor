<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiSumatifTp extends Model
{
    protected $table = 'nilai_sumatif_tps';

    protected $fillable = [
        'nilai_siswa_id',
        'tujuan_pembelajaran_id',
        'nilai',
    ];

    public function nilaiSiswa()
    {
        return $this->belongsTo(NilaiSiswa::class, 'nilai_siswa_id', 'id');
    }

    public function tujuanPembelajaran()
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id', 'id');
    }
}