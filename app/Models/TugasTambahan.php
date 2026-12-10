<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TugasTambahan extends Model
{
    use HasFactory;

    protected $table = 'tugas_tambahans';

    protected $fillable = [
        'nama_tugas',
        'kode_tugas',
        'hak_akses_modul',
        'keterangan',
        'is_active',
    ];

    protected $casts = [
        'hak_akses_modul' => 'array',
        'is_active'       => 'boolean',
    ];

    /**
     * Daftar modul yang dapat diberikan kepada pemegang Tugas Tambahan.
     */
    public static function daftarModulTersedia(): array
    {
        return [
            'data_guru' => [
                'label'        => 'Data Guru',
                'kategori'     => 'Master Akademik',
                'icon'         => 'bi-person-workspace',
                'route'        => 'guru.index',
                'url_patterns' => ['guru', 'guru/*'],
            ],
            'data_kelas' => [
                'label'        => 'Data Kelas & Jurusan',
                'kategori'     => 'Master Akademik',
                'icon'         => 'bi-door-open',
                'route'        => 'kelas.index',
                'url_patterns' => ['kelas', 'kelas/*', 'jurusan', 'jurusan/*'],
            ],
            'wali_kelas' => [
                'label'        => 'Plotting Wali Kelas',
                'kategori'     => 'Master Akademik',
                'icon'         => 'bi-person-badge',
                'route'        => 'wali-kelas.index',
                'url_patterns' => ['wali-kelas', 'wali-kelas/*'],
            ],
            'data_siswa' => [
                'label'        => 'Data Siswa & Alumni',
                'kategori'     => 'Kesiswaan',
                'icon'         => 'bi-people',
                'route'        => 'siswa.index',
                'url_patterns' => ['siswa', 'siswa/*', 'alumni', 'alumni/*'],
            ],
            'anggota_rombel' => [
                'label'        => 'Anggota Rombel & Kenaikan Kelas',
                'kategori'     => 'Kurikulum & Rombel',
                'icon'         => 'bi-person-lines-fill',
                'route'        => 'anggota-kelas.index',
                'url_patterns' => ['anggota-kelas', 'anggota-kelas/*'],
            ],
            'mata_pelajaran' => [
                'label'        => 'Mata Pelajaran & Mapel Tingkat',
                'kategori'     => 'Kurikulum & Rombel',
                'icon'         => 'bi-book',
                'route'        => 'mata-pelajaran.index',
                'url_patterns' => ['mata-pelajaran', 'mata-pelajaran/*', 'mapel-angkatan', 'mapel-angkatan/*'],
            ],
            'pembelajaran' => [
                'label'        => 'Plotting Pembelajaran & Mapel Pilihan',
                'kategori'     => 'Kurikulum & Rombel',
                'icon'         => 'bi-journal-bookmark',
                'route'        => 'pembelajaran.index',
                'url_patterns' => ['pembelajaran', 'pembelajaran/*', 'kelas-pilihan', 'kelas-pilihan/*'],
            ],
            'konfigurasi_nilai' => [
                'label'        => 'Konfigurasi Bobot & Interval Nilai',
                'kategori'     => 'Penilaian & Rapor',
                'icon'         => 'bi-sliders',
                'route'        => 'konfigurasi-nilai.index',
                'url_patterns' => ['konfigurasi-nilai', 'konfigurasi-nilai/*'],
            ],
            'monitoring_nilai' => [
                'label'        => 'Monitoring Nilai Semua Kelas',
                'kategori'     => 'Penilaian & Rapor',
                'icon'         => 'bi-journal-check',
                'route'        => 'nilai-siswa.index',
                'url_patterns' => ['nilai-siswa', 'nilai-siswa/*', 'nilai-pilihan', 'nilai-pilihan/*'],
            ],
            'kokurikuler_admin' => [
                'label'        => 'Kelola Tema & Nilai Kokurikuler',
                'kategori'     => 'Penilaian & Rapor',
                'icon'         => 'bi-award-fill',
                'route'        => 'kokurikuler.index',
                'url_patterns' => ['kokurikuler', 'kokurikuler/*'],
            ],
            'ekstrakurikuler' => [
                'label'        => 'Master Ekstrakurikuler',
                'kategori'     => 'Kesiswaan',
                'icon'         => 'bi-trophy',
                'route'        => 'ekstrakurikuler.index',
                'url_patterns' => ['ekstrakurikuler', 'ekstrakurikuler/*'],
            ],
            'nilai_ekstrakurikuler' => [
                'label'        => 'Nilai Ekstrakurikuler',
                'kategori'     => 'Kesiswaan',
                'icon'         => 'bi-trophy-fill',
                'route'        => 'nilai-ekstrakurikuler.index',
                'url_patterns' => ['nilai-ekstrakurikuler', 'nilai-ekstrakurikuler/*'],
            ],

            'prestasi_kehadiran' => [
                'label'        => 'Data Prestasi Siswa',
                'kategori'     => 'Kesiswaan',
                'icon'         => 'bi-award-fill',
                'route'        => 'prestasi.index',
                'url_patterns' => ['prestasi', 'prestasi/*'],
            ],
            'kehadiran_catatan' => [
                'label'        => 'Kehadiran & Catatan Siswa',
                'kategori'     => 'Kesiswaan',
                'icon'         => 'bi-calendar-check-fill',
                'route'        => 'kehadiran-catatan.index',
                'url_patterns' => ['kehadiran-catatan', 'kehadiran-catatan/*'],
            ],
            'leger_peringkat' => [
                'label'        => 'Leger & Rekap Peringkat Sekolah',
                'kategori'     => 'Penilaian & Rapor',
                'icon'         => 'bi-file-earmark-spreadsheet-fill',
                'route'        => 'leger.index',
                'url_patterns' => ['leger', 'leger/*', 'peringkat', 'peringkat/*'],
            ],
            'cetak_rapor' => [
                'label'        => 'Pengaturan & Cetak Rapor Sekolah',
                'kategori'     => 'Penilaian & Rapor',
                'icon'         => 'bi-printer-fill',
                'route'        => 'rapor.index',
                'url_patterns' => ['rapor', 'rapor/*', 'pengaturan-rapor', 'pengaturan-rapor/*'],
            ],
        ];
    }

    public function gurus(): BelongsToMany
    {
        return $this->belongsToMany(Guru::class, 'guru_tugas_tambahan', 'tugas_tambahan_id', 'guru_id')
            ->withTimestamps();
    }
}
