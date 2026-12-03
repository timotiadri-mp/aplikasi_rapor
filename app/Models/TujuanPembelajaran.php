<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TujuanPembelajaran extends Model
{
    protected $table = 'tujuan_pembelajarans';

    protected $fillable = [
        'pengaturan_id',
        'guru_id',
        'mata_pelajaran_id',
        'angkatan',
        'kode_tp',
        'lingkup_materi',
        'deskripsi_tp',
        'urutan',
    ];

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id', 'id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id', 'id');
    }

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }
}