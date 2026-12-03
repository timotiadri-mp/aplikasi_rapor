<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    protected $table = 'gurus';

    protected $fillable = [
        'nip',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'alamat',
        'no_telp',
        'email',
        'status_guru',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
    ];

    // Relasi ke penugasan mengajar (Mapel & Kelas)
    public function pembelajarans()
    {
        return $this->hasMany(Pembelajaran::class, 'guru_id', 'id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'guru_id', 'id');
    }
}
