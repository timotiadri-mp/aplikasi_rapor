<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KehadiranCatatan extends Model
{
    protected $table = 'kehadiran_catatans';

    protected $fillable = [
        'pengaturan_id',
        'kelas_id',
        'siswa_id',
        'sakit',
        'izin',
        'tanpa_keterangan',
        'catatan_wali_kelas',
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
}