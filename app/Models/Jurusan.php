<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Jurusan extends Model
{
    protected $table = 'jurusans';
    protected $primaryKey = 'jurusan_id';

    // Keamanan Mass Assignment
    protected $fillable = [
        'bidang_keahlian',
        'program_keahlian',
        'konsentrasi_keahlian',
    ];

    // Relasi 1:N ke tabel Kelas (1 Jurusan memiliki banyak Kelas)
    public function kelas()
    {
        return $this->hasMany(Kelas::class, 'jurusan_id', 'jurusan_id');
    }
}