<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKelasPilihan extends Model
{
    protected $table = 'anggota_kelas_pilihans';

    protected $fillable = ['kelas_pilihan_id', 'siswa_id', 'kelas_asal_id'];

    public function kelasPilihan()
    {
        return $this->belongsTo(KelasPilihan::class, 'kelas_pilihan_id', 'id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id', 'id');
    }

    public function kelasAsal()
    {
        return $this->belongsTo(Kelas::class, 'kelas_asal_id', 'kelas_id');
    }
}