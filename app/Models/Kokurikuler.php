<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kokurikuler extends Model
{
    protected $table = 'kokurikulers';

    protected $fillable = [
        'pengaturan_id',
        'kode_kegiatan',
        'nama_kegiatan',
        'tingkat',
        'guru_id',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function gurus()
    {
        return $this->belongsToMany(Guru::class, 'kokurikuler_guru', 'kokurikuler_id', 'guru_id')
            ->withTimestamps();
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id', 'id');
    }

    public function nilaiKokurikulers()
    {
        return $this->hasMany(NilaiKokurikuler::class, 'kokurikuler_id', 'id');
    }
}