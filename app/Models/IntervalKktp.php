<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntervalKktp extends Model
{
    protected $table = 'interval_kktps';

    protected $fillable = [
        'konfigurasi_nilai_id',
        'predikat',
        'nilai_min',
        'nilai_max',
        'deskripsi',
    ];

    public function konfigurasiNilai()
    {
        return $this->belongsTo(KonfigurasiNilai::class, 'konfigurasi_nilai_id', 'id');
    }
}