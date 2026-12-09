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
        'tugas_tambahan', // Kolom baru untuk menyimpan tugas tambahan guru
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
    public function tugasTambahans()
    {
        return $this->belongsToMany(TugasTambahan::class, 'guru_tugas_tambahan', 'guru_id', 'tugas_tambahan_id')
            ->withTimestamps();
    }

    /**
     * Sinkronkan relasi pivot sekaligus perbarui field tugas_tambahan pada tabel gurus.
     */
    public function syncTugasTambahan(array $tugasTambahanIds): void
    {
        $ids = array_values(array_unique(array_filter($tugasTambahanIds)));
        $this->tugasTambahans()->sync($ids);

        $namaList = TugasTambahan::whereIn('id', $ids)
            ->orderBy('nama_tugas', 'asc')
            ->pluck('nama_tugas')
            ->implode(', ');

        $this->update([
            'tugas_tambahan' => $namaList !== '' ? $namaList : null,
        ]);
    }
}
