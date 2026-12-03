<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KonfigurasiNilai extends Model
{
    protected $table = 'konfigurasi_nilais';

    protected $fillable = [
        'pengaturan_id',
        'guru_id',
        'mata_pelajaran_id',
        'bobot_sumatif',
        'bobot_sas',
    ];

    public function pengaturan()
    {
        return $this->belongsTo(Pengaturan::class, 'pengaturan_id', 'pengaturan_id');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id', 'id');
    }

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id', 'id');
    }

    public function intervals()
    {
        return $this->hasMany(IntervalKktp::class, 'konfigurasi_nilai_id', 'id')
                    ->orderBy('nilai_min', 'asc');
    }
}