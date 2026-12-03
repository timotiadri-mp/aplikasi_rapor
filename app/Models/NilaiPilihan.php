<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiPilihan extends Model
{
    protected $table = 'nilai_pilihans';

    protected $fillable = [
        'kelas_pilihan_id',
        'siswa_id',
        'rata_sumatif',
        'nilai_sas',
        'nilai_akhir',
        'predikat',
        'deskripsi_tertinggi',
        'deskripsi_terendah',
        'is_validated',
        'validated_at',
        'validated_by',
    ];

    protected $casts = [
        'is_validated' => 'boolean',
        'validated_at' => 'datetime',
    ];

    public function kelasPilihan()
    {
        return $this->belongsTo(KelasPilihan::class, 'kelas_pilihan_id', 'id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id', 'id');
    }

    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by', 'id');
    }

    public function detailTps()
    {
        return $this->hasMany(NilaiPilihanTp::class, 'nilai_pilihan_id', 'id');
    }
}