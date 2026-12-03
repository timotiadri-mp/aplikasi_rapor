<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'guru_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    /**
     * Mengecek apakah guru ini terdaftar sebagai Wali Kelas pada Tahun Ajaran aktif
     */
    public function waliKelasAktif()
    {
        if (!$this->guru_id) {
            return null;
        }

        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        if (!$pengaturanAktif) {
            return null;
        }

        return WaliKelas::with('kelas')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('guru_id', $this->guru_id)
            ->first();
    }
}