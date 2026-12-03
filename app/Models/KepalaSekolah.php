<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KepalaSekolah extends Model
{
    protected $table = 'kepala_sekolahs';
    protected $primaryKey = 'kepalasekolah_id';

    protected $fillable = [
        'nama',
        'nip',
        'jenis_kelamin',
        'agama',
        'tanggal_lahir',
        'email',
        'no_tlp',
        'alamat',
        'foto',
    ];

    public function sekolah()
    {
        return $this->hasOne(Sekolah::class, 'kepalasekolah_id', 'kepalasekolah_id');
    }
}