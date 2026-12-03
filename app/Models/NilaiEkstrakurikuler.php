<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiEkstrakurikuler extends Model
{
    protected $table = 'nilai_ekstrakurikulers';

    protected $fillable = [
        'pengaturan_id',
        'kelas_id',
        'siswa_id',
        'ekstrakurikuler_id',
        'predikat',
        'keterangan',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id', 'kelas_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id', 'id');
    }

    public function ekstrakurikuler()
    {
        return $this->belongsTo(Ekstrakurikuler::class, 'ekstrakurikuler_id', 'id');
    }
}