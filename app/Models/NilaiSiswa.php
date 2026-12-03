<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiSiswa extends Model
{
    protected $table = 'nilai_siswas';

    protected $fillable = [
        'pengaturan_id',
        'pembelajaran_id',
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

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function pembelajaran()
    {
        return $this->belongsTo(Pembelajaran::class, 'pembelajaran_id', 'id');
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
        return $this->hasMany(NilaiSumatifTp::class, 'nilai_siswa_id', 'id');
    }
}