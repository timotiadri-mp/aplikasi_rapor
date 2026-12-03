<?php

namespace App\Services;

use App\Models\AnggotaKelas;
use App\Models\AnggotaKelasPilihan;
use App\Models\KelasPilihan;
use App\Models\NilaiSiswa;
use App\Models\Notifikasi;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\WaliKelas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class NotifikasiService
{
    /**
     * Notifikasi saat Guru/Admin memvalidasi nilai mata pelajaran reguler.
     */
    public static function kirimValidasiReguler(Pengaturan $pengaturan, Pembelajaran $pembelajaran): void
    {
        $pembelajaran->loadMissing(['guru', 'mataPelajaran', 'kelas']);

        $namaGuru  = $pembelajaran->guru->nama_lengkap ?? 'Guru Pengajar';
        $namaMapel = $pembelajaran->mataPelajaran->nama_mapel ?? 'Mata Pelajaran';
        $namaKelas = $pembelajaran->kelas->nama_kelas ?? 'Kelas';

        // Cek progres validasi jika mata pelajaran diampu oleh tim pengajar (> 1 guru)
        $semuaPbMapel = Pembelajaran::where('pengaturan_id', $pengaturan->pengaturan_id)
            ->where('kelas_id', $pembelajaran->kelas_id)
            ->where('mata_pelajaran_id', $pembelajaran->mata_pelajaran_id)
            ->pluck('id');

        $totalTim    = $semuaPbMapel->count();
        $jumlahValid = NilaiSiswa::whereIn('pembelajaran_id', $semuaPbMapel)
            ->where('is_validated', true)
            ->distinct()
            ->count('pembelajaran_id');

        // 1. Kirim notifikasi ke Wali Kelas
        $waliUserIds = self::getWaliKelasUserIds($pengaturan->pengaturan_id, [$pembelajaran->kelas_id]);

        if ($totalTim > 1 && $jumlahValid < $totalTim) {
            $judulWali = "Progres Validasi Tim Pengajar: {$namaMapel}";
            $pesanWali = "{$namaGuru} telah memvalidasi nilai {$namaMapel} kelas {$namaKelas} ({$jumlahValid} dari {$totalTim} guru sudah validasi).";
            $tipeWali  = 'tim_pengajar';
        } elseif ($totalTim > 1 && $jumlahValid >= $totalTim) {
            $judulWali = "Nilai Gabungan Siap: {$namaMapel}";
            $pesanWali = "Seluruh tim pengajar ({$totalTim} guru) telah memvalidasi nilai {$namaMapel} kelas {$namaKelas}. Nilai akhir gabungan sudah masuk ke Leger & Rapor.";
            $tipeWali  = 'validasi_selesai';
        } else {
            $judulWali = "Nilai Akhir Tervalidasi: {$namaMapel}";
            $pesanWali = "{$namaGuru} telah memvalidasi nilai {$namaMapel} untuk kelas {$namaKelas}. Nilai sudah masuk ke Leger & Rapor.";
            $tipeWali  = 'validasi_selesai';
        }

        self::kirimKeUsers(
            $waliUserIds,
            $tipeWali,
            $judulWali,
            $pesanWali,
            route('guru.wali-kelas.leger.index')
        );

        // 2. Kirim notifikasi ke Admin
        $adminUserIds = self::getAdminUserIds();
        $infoTim      = $totalTim > 1 ? " ({$jumlahValid}/{$totalTim} tim pengajar)" : '';

        self::kirimKeUsers(
            $adminUserIds,
            'validasi_nilai',
            "Validasi Nilai: {$namaMapel} ({$namaKelas})",
            "{$namaGuru} telah memvalidasi nilai {$namaMapel} kelas {$namaKelas}{$infoTim}.",
            route('nilai-siswa.index', ['pembelajaran_id' => $pembelajaran->id])
        );
    }

    /**
     * Notifikasi saat Admin membatalkan validasi nilai mata pelajaran reguler.
     */
    public static function kirimBatalValidasiReguler(Pengaturan $pengaturan, Pembelajaran $pembelajaran): void
    {
        $pembelajaran->loadMissing(['guru', 'mataPelajaran', 'kelas']);

        $namaMapel = $pembelajaran->mataPelajaran->nama_mapel ?? 'Mata Pelajaran';
        $namaKelas = $pembelajaran->kelas->nama_kelas ?? 'Kelas';

        $waliUserIds = self::getWaliKelasUserIds($pengaturan->pengaturan_id, [$pembelajaran->kelas_id]);

        self::kirimKeUsers(
            $waliUserIds,
            'batal_validasi',
            "Pembatalan Validasi: {$namaMapel}",
            "Administrator membatalkan validasi nilai {$namaMapel} untuk kelas {$namaKelas}. Status nilai kembali menjadi Nilai Sementara.",
            route('guru.wali-kelas.leger.index')
        );
    }

    /**
     * Notifikasi saat Guru/Admin memvalidasi nilai mata pelajaran pilihan.
     */
    public static function kirimValidasiPilihan(Pengaturan $pengaturan, KelasPilihan $kelasPilihan): void
    {
        $kelasPilihan->loadMissing(['guru', 'mataPelajaran']);

        $namaGuru  = $kelasPilihan->guru->nama_lengkap ?? 'Guru Pengajar';
        $namaMapel = $kelasPilihan->nama_mapel_pilihan ?: ($kelasPilihan->mataPelajaran->nama_mapel ?? 'Mapel Pilihan');
        $namaKelas = $kelasPilihan->nama_kelas_pilihan ?? 'Kelas Pilihan';

        // Cari semua kelas asal siswa yang tergabung di kelas mapel pilihan ini
        $siswaIds = AnggotaKelasPilihan::where('kelas_pilihan_id', $kelasPilihan->id)
            ->pluck('siswa_id')
            ->toArray();

        $kelasAsalIds = AnggotaKelas::where('pengaturan_id', $pengaturan->pengaturan_id)
            ->whereIn('siswa_id', $siswaIds)
            ->pluck('kelas_id')
            ->unique()
            ->toArray();

        // 1. Kirim ke Wali Kelas dari masing-masing kelas asal siswa
        $waliUserIds = self::getWaliKelasUserIds($pengaturan->pengaturan_id, $kelasAsalIds);

        self::kirimKeUsers(
            $waliUserIds,
            'validasi_selesai',
            "Nilai Mapel Pilihan Tervalidasi: {$namaMapel}",
            "{$namaGuru} telah memvalidasi nilai Mapel Pilihan {$namaMapel} ({$namaKelas}). Nilai sudah masuk ke Leger & Rapor.",
            route('guru.wali-kelas.leger.index')
        );

        // 2. Kirim ke Admin
        $adminUserIds = self::getAdminUserIds();

        self::kirimKeUsers(
            $adminUserIds,
            'validasi_nilai',
            "Validasi Mapel Pilihan: {$namaMapel}",
            "{$namaGuru} telah memvalidasi nilai {$namaMapel} ({$namaKelas}).",
            route('nilai-pilihan.index', ['kelas_pilihan_id' => $kelasPilihan->id])
        );
    }

    /**
     * Notifikasi saat Admin membatalkan validasi nilai mata pelajaran pilihan.
     */
    public static function kirimBatalValidasiPilihan(Pengaturan $pengaturan, KelasPilihan $kelasPilihan): void
    {
        $kelasPilihan->loadMissing(['mataPelajaran']);

        $namaMapel = $kelasPilihan->nama_mapel_pilihan ?: ($kelasPilihan->mataPelajaran->nama_mapel ?? 'Mapel Pilihan');
        $namaKelas = $kelasPilihan->nama_kelas_pilihan ?? 'Kelas Pilihan';

        $siswaIds = AnggotaKelasPilihan::where('kelas_pilihan_id', $kelasPilihan->id)
            ->pluck('siswa_id')
            ->toArray();

        $kelasAsalIds = AnggotaKelas::where('pengaturan_id', $pengaturan->pengaturan_id)
            ->whereIn('siswa_id', $siswaIds)
            ->pluck('kelas_id')
            ->unique()
            ->toArray();

        $waliUserIds = self::getWaliKelasUserIds($pengaturan->pengaturan_id, $kelasAsalIds);

        self::kirimKeUsers(
            $waliUserIds,
            'batal_validasi',
            "Pembatalan Validasi Mapel Pilihan: {$namaMapel}",
            "Administrator membatalkan validasi nilai {$namaMapel} ({$namaKelas}). Status nilai kembali menjadi Nilai Sementara.",
            route('guru.wali-kelas.leger.index')
        );
    }

    private static function getWaliKelasUserIds(int $pengaturanId, array $kelasIds): array
    {
        if (empty($kelasIds)) {
            return [];
        }

        $guruIds = WaliKelas::where('pengaturan_id', $pengaturanId)
            ->whereIn('kelas_id', $kelasIds)
            ->pluck('guru_id')
            ->filter()
            ->unique()
            ->toArray();

        if (empty($guruIds)) {
            return [];
        }

        return User::whereIn('guru_id', $guruIds)
            ->pluck('id')
            ->toArray();
    }

    private static function getAdminUserIds(): array
    {
        $currentUserId = Auth::id();

        return User::where('role', 'admin')
            ->when($currentUserId, fn($q) => $q->where('id', '!=', $currentUserId))
            ->pluck('id')
            ->toArray();
    }

    private static function kirimKeUsers(array $userIds, string $tipe, string $judul, string $pesan, ?string $url = null): void
    {
        if (!Schema::hasTable('notifikasis')) {
            return;
        }

        $uniqueUserIds = array_unique(array_filter($userIds));
        foreach ($uniqueUserIds as $uid) {
            Notifikasi::create([
                'user_id' => $uid,
                'tipe'    => $tipe,
                'judul'   => $judul,
                'pesan'   => $pesan,
                'url'     => $url,
                'is_read' => false,
            ]);
        }
    }
}