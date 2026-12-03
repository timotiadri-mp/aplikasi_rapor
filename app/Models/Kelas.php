<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelas extends Model
{
    protected $table = 'kelas';
    protected $primaryKey = 'kelas_id';

    // Keamanan Mass Assignment
    protected $fillable = [
        'nama_kelas',
        'jurusan_id',
        'angkatan',
    ];

    // Relasi Many-to-One ke tabel Jurusan
    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id', 'jurusan_id');
    }
    public function anggota()
    {
        return $this->hasMany(AnggotaKelas::class, 'kelas_id', 'kelas_id');
    }
    public function pembelajarans()
    {
        return $this->hasMany(Pembelajaran::class, 'kelas_id', 'kelas_id');
    }
}