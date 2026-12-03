<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturans';
    protected $primaryKey = 'pengaturan_id';

    protected $fillable = [
        'tahun_ajaran',
        'semester',
        'jenis_rapor',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}