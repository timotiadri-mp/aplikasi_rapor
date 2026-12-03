<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prestasi extends Model
{
    protected $table = 'prestasis';

    protected $fillable = [
        'pengaturan_id',
        'kategori',
        'jenis_lomba',
        'penyelenggara',
        'hasil',
        'tingkat',
        'keterangan',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function siswas()
    {
        return $this->belongsToMany(Siswa::class, 'prestasi_siswa', 'prestasi_id', 'siswa_id')
                    ->withTimestamps();
    }
}