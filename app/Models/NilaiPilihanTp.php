<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiPilihanTp extends Model
{
    protected $table = 'nilai_pilihan_tps';

    protected $fillable = ['nilai_pilihan_id', 'tujuan_pembelajaran_id', 'nilai'];

    public function nilaiPilihan()
    {
        return $this->belongsTo(NilaiPilihan::class, 'nilai_pilihan_id', 'id');
    }

    public function tujuanPembelajaran()
    {
        return $this->belongsTo(TujuanPembelajaran::class, 'tujuan_pembelajaran_id', 'id');
    }
}