<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswas';

    protected $fillable = [
        'nis',
        'nisn',
        'nama_lengkap',
        'jenis_kelamin',
        'agama',
        'tanggal_masuk',
        'pengaturan_id',
        'status_siswa',
    ];

    protected $casts = [
        'tanggal_masuk' => 'date',
    ];

    // Relasi ke tabel Pengaturan (Tahun Pelajaran mulai masuk)
    public function tahunMasuk()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }
    
    // Relasi BARU: Mendapatkan data saat siswa dinyatakan lulus
    public function riwayatLulus()
    {
        return $this->hasOne(\App\Models\AnggotaKelas::class, 'siswa_id', 'id')
                    ->where('status_akhir', 'lulus')
                    ->latest();
    }
}