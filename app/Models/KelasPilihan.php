<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasPilihan extends Model
{
    protected $table = 'kelas_pilihans';

    protected $fillable = [
        'pengaturan_id',
        'mata_pelajaran_id',
        'nama_mapel_pilihan',
        'angkatan',
        'nama_kelas_pilihan',
        'guru_id',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id', 'id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id', 'id');
    }

    public function anggotas()
    {
        return $this->hasMany(AnggotaKelasPilihan::class, 'kelas_pilihan_id', 'id');
    }
}
