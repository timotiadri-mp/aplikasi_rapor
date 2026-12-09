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
    public function getGuruProfil(): ?Guru
    {
        if (!empty($this->guru_id)) {
            return Guru::with('tugasTambahans')->find($this->guru_id);
        }

        if (!empty($this->email)) {
            return Guru::with('tugasTambahans')->where('email', $this->email)->first();
        }

        return null;
    }

    public function tugasTambahanAktif()
    {
        $guru = $this->getGuruProfil();
        if (!$guru) {
            return collect();
        }

        return $guru->tugasTambahans->where('is_active', true)->values();
    }

    public function modulTugasTambahan(): array
    {
        return $this->tugasTambahanAktif()
            ->pluck('hak_akses_modul')
            ->filter()
            ->flatten()
            ->unique()
            ->values()
            ->toArray();
    }

    public function punyaAksesModul(string $kodeModul): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($kodeModul, $this->modulTugasTambahan(), true);
    }
}