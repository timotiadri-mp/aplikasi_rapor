<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MapelAngkatan extends Model
{
    protected $table = 'mapel_angkatans';

    protected $fillable = [
        'angkatan',
        'mata_pelajaran_id',
    ];

    public function mataPelajaran()
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id', 'id');
    }
}