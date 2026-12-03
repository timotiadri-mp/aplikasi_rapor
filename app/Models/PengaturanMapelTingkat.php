<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengaturanMapelTingkat extends Model
{
    protected $table = 'pengaturan_mapel_tingkats';

    protected $fillable = [
        'tingkat',
        'mata_pelajaran_id',
        'no_urut',
        'is_active',
    ];

    protected $casts = [
        'no_urut'   => 'integer',
        'is_active' => 'boolean',
    ];
}