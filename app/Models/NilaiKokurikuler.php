<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiKokurikuler extends Model
{
    protected $table = 'nilai_kokurikulers';

    protected $fillable = [
        'pengaturan_id',
        'kokurikuler_id',
        'kelas_id',
        'siswa_id',
        'deskripsi',
    ];
    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }
    public function kokurikuler()
    {
        return $this->belongsTo(Kokurikuler::class, 'kokurikuler_id', 'id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kelas_id', 'kelas_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id', 'id');
    }
}
