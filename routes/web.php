<?php

use App\Http\Controllers\AnggotaKelasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EkstrakurikulerController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\GuruDashboardController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\KehadiranCatatanController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KelasPilihanController;
use App\Http\Controllers\KepalaSekolahController;
use App\Http\Controllers\KokurikulerController;
use App\Http\Controllers\KonfigurasiNilaiController;
use App\Http\Controllers\LegerController;
use App\Http\Controllers\MapelAngkatanController;
use App\Http\Controllers\MataPelajaranController;
use App\Http\Controllers\NilaiEkstrakurikulerController;
use App\Http\Controllers\NilaiPilihanController;
use App\Http\Controllers\NilaiSiswaController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PembelajaranController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PengaturanRaporController;
use App\Http\Controllers\PeringkatController;
use App\Http\Controllers\PrestasiController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RaporController;
use App\Http\Controllers\SekolahController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\TugasTambahanController;
use App\Http\Controllers\TujuanPembelajaranController;
use App\Http\Controllers\WaliKelasController;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\Sekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// =========================================================================
// 1. AUTENTIKASI (LOGIN & LOGOUT)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.proses');
});

// Notifikasi Admin & Wali Kelas
Route::get('/notifikasi/{id}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
Route::delete('/notifikasi/bersihkan', [NotifikasiController::class, 'bersihkan'])->name('notifikasi.bersihkan');

Route::middleware('auth')->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

Route::get('/', function () {
    if (Auth::check()) {
        return Auth::user()->isGuru()
            ? redirect()->route('guru.dashboard')
            : redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

// =========================================================================
// 2. GRUP ROUTE KHUSUS GURU & WALI KELAS
// =========================================================================
Route::middleware(['auth', 'role:guru'])
    ->prefix('guru')
    ->name('guru.')
    ->group(function () {

        Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');

        // Input Nilai Mata Pelajaran Reguler Guru
        Route::get('/nilai', [NilaiSiswaController::class, 'index'])->name('nilai.index');
        Route::post('/nilai/store', [NilaiSiswaController::class, 'store'])->name('nilai.store');
        Route::put('/nilai/update-bobot/{id}', [NilaiSiswaController::class, 'updateBobot'])->name('nilai.update-bobot');
        Route::get('/nilai/export', [NilaiSiswaController::class, 'exportExcel'])->name('nilai.export');
        Route::post('/nilai/import', [NilaiSiswaController::class, 'importExcel'])->name('nilai.import');

        // Input Nilai Mata Pelajaran Pilihan Guru
        Route::get('/nilai-pilihan', [NilaiPilihanController::class, 'index'])->name('nilai-pilihan.index');
        Route::post('/nilai-pilihan/store', [NilaiPilihanController::class, 'store'])->name('nilai-pilihan.store');
        Route::put('/nilai-pilihan/update-bobot/{id}', [NilaiPilihanController::class, 'updateBobot'])->name('nilai-pilihan.update-bobot');
        Route::post('/nilai-pilihan/validasi', [NilaiPilihanController::class, 'validasi'])->name('nilai-pilihan.validasi');
        Route::get('/nilai-pilihan/export', [NilaiPilihanController::class, 'exportExcel'])->name('nilai-pilihan.export');
        Route::post('/nilai-pilihan/import', [NilaiPilihanController::class, 'importExcel'])->name('nilai-pilihan.import');

        // Input Nilai Kokurikuler Guru Pembina
        Route::get('/kokurikuler', [KokurikulerController::class, 'index'])->name('kokurikuler.index');
        Route::post('/kokurikuler/nilai', [KokurikulerController::class, 'storeNilai'])->name('kokurikuler.nilai.store');
        Route::get('/kokurikuler/template', [KokurikulerController::class, 'downloadTemplate'])->name('kokurikuler.template');
        Route::post('/kokurikuler/import', [KokurikulerController::class, 'importExcel'])->name('kokurikuler.import');

        // Menu Khusus Wali Kelas (Dilindungi middleware wali_kelas)
        Route::middleware('wali_kelas')
            ->prefix('wali-kelas')
            ->name('wali-kelas.')
            ->group(function () {
                Route::get('/siswa', [WaliKelasController::class, 'siswaIndex'])->name('siswa.index');
                Route::put('/siswa/{id}', [WaliKelasController::class, 'siswaUpdate'])->name('siswa.update');
                Route::get('/siswa/export', [WaliKelasController::class, 'siswaExport'])->name('siswa.export');

                Route::get('/kehadiran', [KehadiranCatatanController::class, 'index'])->name('kehadiran.index');
                Route::get('/ekskul', [NilaiEkstrakurikulerController::class, 'index'])->name('ekskul.index');
                Route::get('/prestasi', [PrestasiController::class, 'index'])->name('prestasi.index');
                Route::get('/leger', [LegerController::class, 'index'])->name('leger.index');
                Route::get('/peringkat', [PeringkatController::class, 'index'])->name('peringkat.index');
                Route::get('/rapor', [RaporController::class, 'index'])->name('rapor');
            });
    });

// =========================================================================
// 3. ENDPOINT PENILAIAN, TP & WALI KELAS BERSAMA (ADMIN & GURU TERVERIFIKASI)
// =========================================================================
Route::middleware(['auth', 'role:admin,guru'])->group(function () {
    // Export & Import Nilai Mapel Pilihan
    Route::get('/nilai-pilihan/export', [NilaiPilihanController::class, 'exportExcel'])->name('nilai-pilihan.export');
    Route::post('/nilai-pilihan/import', [NilaiPilihanController::class, 'importExcel'])->name('nilai-pilihan.import');

    // Leger & Peringkat
    Route::get('/leger', [LegerController::class, 'index'])->name('leger.index');
    Route::get('/leger/export', [LegerController::class, 'exportExcel'])->name('leger.export');
    Route::get('/peringkat', [PeringkatController::class, 'index'])->name('peringkat.index');
    Route::get('/peringkat/export', [PeringkatController::class, 'exportExcel'])->name('peringkat.export');

    // Tujuan Pembelajaran (TP)
    Route::get('/tujuan-pembelajaran', [TujuanPembelajaranController::class, 'index'])->name('tujuan-pembelajaran.index');
    Route::post('/tujuan-pembelajaran/sync', [TujuanPembelajaranController::class, 'sync'])->name('tujuan-pembelajaran.sync');
    Route::get('/tujuan-pembelajaran/template', [TujuanPembelajaranController::class, 'downloadTemplate'])->name('tujuan-pembelajaran.template');
    Route::post('/tujuan-pembelajaran/import', [TujuanPembelajaranController::class, 'importExcel'])->name('tujuan-pembelajaran.import');

    // Nilai Reguler & Pilihan
    Route::get('/nilai-siswa', [NilaiSiswaController::class, 'index'])->name('nilai-siswa.index');
    Route::post('/nilai-siswa/store', [NilaiSiswaController::class, 'store'])->name('nilai-siswa.store');
    Route::put('/nilai-siswa/update-bobot/{id}', [NilaiSiswaController::class, 'updateBobot'])->name('nilai-siswa.update-bobot');
    Route::get('/nilai-siswa/export', [NilaiSiswaController::class, 'exportExcel'])->name('nilai-siswa.export');
    Route::post('/nilai-siswa/import', [NilaiSiswaController::class, 'importExcel'])->name('nilai-siswa.import');
    Route::post('/nilai-siswa/validasi', [NilaiSiswaController::class, 'validasi'])->name('nilai-siswa.validasi');

    Route::get('/nilai-pilihan', [NilaiPilihanController::class, 'index'])->name('nilai-pilihan.index');
    Route::post('/nilai-pilihan/store', [NilaiPilihanController::class, 'store'])->name('nilai-pilihan.store');
    Route::put('/nilai-pilihan/update-bobot/{id}', [NilaiPilihanController::class, 'updateBobot'])->name('nilai-pilihan.update-bobot');
    Route::post('/nilai-pilihan/validasi', [NilaiPilihanController::class, 'validasi'])->name('nilai-pilihan.validasi');

    // Kehadiran & Catatan Wali Kelas
    Route::get('/kehadiran-catatan', [KehadiranCatatanController::class, 'index'])->name('kehadiran-catatan.index');
    Route::post('/kehadiran-catatan/store', [KehadiranCatatanController::class, 'store'])->name('kehadiran-catatan.store');
    Route::get('/kehadiran-catatan/template', [KehadiranCatatanController::class, 'downloadTemplate'])->name('kehadiran-catatan.template');
    Route::post('/kehadiran-catatan/import', [KehadiranCatatanController::class, 'importExcel'])->name('kehadiran-catatan.import');

    // Nilai Ekstrakurikuler
    Route::get('/nilai-ekstrakurikuler', [NilaiEkstrakurikulerController::class, 'index'])->name('nilai-ekstrakurikuler.index');
    Route::post('/nilai-ekstrakurikuler/store', [NilaiEkstrakurikulerController::class, 'store'])->name('nilai-ekstrakurikuler.store');

    // Data Prestasi Siswa
    Route::get('/prestasi', [PrestasiController::class, 'index'])->name('prestasi.index');
    Route::post('/prestasi', [PrestasiController::class, 'store'])->name('prestasi.store');
    Route::put('/prestasi/{id}', [PrestasiController::class, 'update'])->name('prestasi.update');
    Route::delete('/prestasi/{id}', [PrestasiController::class, 'destroy'])->name('prestasi.destroy');

    // Cetak Rapor
    Route::get('/rapor', [RaporController::class, 'index'])->name('rapor.index');
    Route::get('/rapor/cetak-siswa/{siswa}', [RaporController::class, 'cetakSiswa'])->name('rapor.cetak-siswa');
    Route::get('/rapor/cetak-kelas/{kelas}', [RaporController::class, 'cetakKelas'])->name('rapor.cetak-kelas');
    Route::get('/rapor/download-pdf-kelas/{kelas}', [RaporController::class, 'downloadPdfKelas'])->name('rapor.download-pdf-kelas');

    // Input Nilai Kokurikuler (Admin & Guru Pengampu)
    Route::get('/kokurikuler', [KokurikulerController::class, 'index'])->name('kokurikuler.index');
    Route::post('/kokurikuler/nilai', [KokurikulerController::class, 'storeNilai'])->name('kokurikuler.nilai.store');
    Route::get('/kokurikuler/template', [KokurikulerController::class, 'downloadTemplate'])->name('kokurikuler.template');
    Route::post('/kokurikuler/import', [KokurikulerController::class, 'importExcel'])->name('kokurikuler.import');
});

// =========================================================================
// 4. MODUL OPERASIONAL (ADMIN & GURU PEMEGANG TUGAS TAMBAHAN / WAKA)
// =========================================================================
Route::middleware(['auth', 'akses_modul:data_guru'])->group(function () {
    Route::get('/guru/template', [GuruController::class, 'downloadTemplate'])->name('guru.template');
    Route::post('/guru/import', [GuruController::class, 'importExcel'])->name('guru.import');
    Route::get('/guru/export', [GuruController::class, 'export'])->name('guru.export');
    Route::post('/guru/{id}/reset-password', [GuruController::class, 'resetPassword'])->name('guru.reset-password');
    Route::resource('guru', GuruController::class)->except(['create', 'edit']);
});

Route::middleware(['auth', 'akses_modul'])->group(function () {
    // Jurusan & Kelas
    Route::resource('jurusan', JurusanController::class)->except(['create', 'show', 'edit']);
    Route::resource('kelas', KelasController::class)->except(['create', 'show', 'edit']);

    // Plotting Wali Kelas
    Route::get('/wali-kelas', [WaliKelasController::class, 'index'])->name('wali-kelas.index');
    Route::post('/wali-kelas', [WaliKelasController::class, 'store'])->name('wali-kelas.store');
    Route::delete('/wali-kelas/{id}', [WaliKelasController::class, 'destroy'])->name('wali-kelas.destroy');
    Route::post('/wali-kelas/salin-naik-kelas', [WaliKelasController::class, 'salinNaikKelas'])->name('wali-kelas.salin-naik-kelas');

    // Data Siswa & Alumni
    Route::get('/siswa/template', [SiswaController::class, 'downloadTemplate'])->name('siswa.template');
    Route::post('/siswa/import', [SiswaController::class, 'importExcel'])->name('siswa.import');
    Route::get('/siswa/alumni', [SiswaController::class, 'alumni'])->name('siswa.alumni');
    Route::get('/alumni', [SiswaController::class, 'alumni'])->name('alumni.index');
    Route::resource('siswa', SiswaController::class)->except(['create', 'edit']);

    // Mata Pelajaran & Mapel per Tingkat
    Route::resource('mata-pelajaran', MataPelajaranController::class)->except(['create', 'show', 'edit']);
    Route::get('/mapel-angkatan', [MapelAngkatanController::class, 'index'])->name('mapel-angkatan.index');
    Route::post('/mapel-angkatan/sync', [MapelAngkatanController::class, 'sync'])->name('mapel-angkatan.sync');

    // Pembelajaran & Kelas Mapel Pilihan
    Route::get('/pembelajaran', [PembelajaranController::class, 'index'])->name('pembelajaran.index');
    Route::post('/pembelajaran/store', [PembelajaranController::class, 'store'])->name('pembelajaran.store');
    Route::delete('/pembelajaran/{id}', [PembelajaranController::class, 'destroy'])->name('pembelajaran.destroy');

    Route::get('/kelas-pilihan', [KelasPilihanController::class, 'index'])->name('kelas-pilihan.index');
    Route::post('/kelas-pilihan', [KelasPilihanController::class, 'store'])->name('kelas-pilihan.store');
    Route::put('/kelas-pilihan/{id}', [KelasPilihanController::class, 'update'])->name('kelas-pilihan.update');
    Route::delete('/kelas-pilihan/{id}', [KelasPilihanController::class, 'destroy'])->name('kelas-pilihan.destroy');
    Route::post('/kelas-pilihan/anggota', [KelasPilihanController::class, 'storeAnggota'])->name('kelas-pilihan.anggota.store');
    Route::delete('/kelas-pilihan/anggota/{id}', [KelasPilihanController::class, 'destroyAnggota'])->name('kelas-pilihan.anggota.destroy');

    // Anggota Rombel & Kenaikan Kelas
    Route::get('/anggota-kelas/kenaikan', [AnggotaKelasController::class, 'kenaikanKelas'])->name('anggota-kelas.kenaikan');
    Route::get('/anggota-kelas/kenaikan/get-siswa', [AnggotaKelasController::class, 'getSiswaKenaikan'])->name('anggota-kelas.get-siswa');
    Route::post('/anggota-kelas/kenaikan/proses', [AnggotaKelasController::class, 'prosesKenaikan'])->name('anggota-kelas.proses');
    Route::get('/anggota-kelas', [AnggotaKelasController::class, 'index'])->name('anggota-kelas.index');
    Route::get('/anggota-kelas/{kelas_id}/manage', [AnggotaKelasController::class, 'manage'])->name('anggota-kelas.manage');
    Route::get('/anggota-kelas/{kelas_id}/export', [AnggotaKelasController::class, 'exportExcel'])->name('anggota-kelas.export');
    Route::post('/anggota-kelas/{kelas_id}/store', [AnggotaKelasController::class, 'store'])->name('anggota-kelas.store');
    Route::put('/anggota-kelas/siswa/{id}', [AnggotaKelasController::class, 'updateSiswa'])->name('anggota-kelas.siswa.update');
    Route::delete('/anggota-kelas/{id}', [AnggotaKelasController::class, 'destroy'])->name('anggota-kelas.destroy');

    // Konfigurasi Nilai
    Route::get('/konfigurasi-nilai', [KonfigurasiNilaiController::class, 'index'])->name('konfigurasi-nilai.index');
    Route::put('/konfigurasi-nilai/{id}/bobot', [KonfigurasiNilaiController::class, 'updateBobot'])->name('konfigurasi-nilai.bobot');
    Route::post('/konfigurasi-nilai/interval', [KonfigurasiNilaiController::class, 'storeInterval'])->name('konfigurasi-nilai.interval.store');
    Route::put('/konfigurasi-nilai/interval/{id}', [KonfigurasiNilaiController::class, 'updateInterval'])->name('konfigurasi-nilai.interval.update');
    Route::delete('/konfigurasi-nilai/interval/{id}', [KonfigurasiNilaiController::class, 'destroyInterval'])->name('konfigurasi-nilai.interval.destroy');

    // Kelola Master Tema Kegiatan Kokurikuler
    Route::post('/kokurikuler/kegiatan', [KokurikulerController::class, 'storeKegiatan'])->name('kokurikuler.kegiatan.store');
    Route::put('/kokurikuler/kegiatan/{id}', [KokurikulerController::class, 'updateKegiatan'])->name('kokurikuler.kegiatan.update');
    Route::delete('/kokurikuler/kegiatan/{id}', [KokurikulerController::class, 'destroyKegiatan'])->name('kokurikuler.kegiatan.destroy');

    // Master Ekstrakurikuler & Pengaturan Rapor
    Route::get('/ekstrakurikuler', [EkstrakurikulerController::class, 'index'])->name('ekstrakurikuler.index');
    Route::post('/ekstrakurikuler', [EkstrakurikulerController::class, 'store'])->name('ekstrakurikuler.store');
    Route::put('/ekstrakurikuler/{id}', [EkstrakurikulerController::class, 'update'])->name('ekstrakurikuler.update');
    Route::delete('/ekstrakurikuler/{id}', [EkstrakurikulerController::class, 'destroy'])->name('ekstrakurikuler.destroy');

    Route::get('/pengaturan-rapor', [PengaturanRaporController::class, 'index'])->name('pengaturan-rapor.index');
    Route::post('/pengaturan-rapor', [PengaturanRaporController::class, 'update'])->name('pengaturan-rapor.update');
});

// =========================================================================
// 5. GRUP ROUTE KHUSUS ADMIN
// =========================================================================
Route::middleware(['auth', 'role:admin'])->group(function () {
    // Dashboard Admin
    Route::get('/dashboard', function () {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first()
            ?? Pengaturan::first()
            ?? Pengaturan::create([
                'tahun_ajaran' => '2026/2027',
                'semester'     => 'Ganjil',
                'jenis_rapor'  => 'Kurikulum Merdeka',
                'is_active'    => true,
            ]);

        $pengaturanId = $pengaturanAktif->pengaturan_id;

        // 1. Hitung total siswa aktif langsung dari tabel siswas
        $siswaQuery = \App\Models\Siswa::query();
        if (\Illuminate\Support\Facades\Schema::hasColumn('siswas', 'status')) {
            $siswaQuery->where('status', 'Aktif');
        }
        $totalSiswaAktif = $siswaQuery->count();

        // 2. Ambil data anggota rombel pada Tahun Pelajaran aktif
        $anggotaAktif = \App\Models\AnggotaKelas::with('siswa:id,jenis_kelamin')
            ->where('pengaturan_id', $pengaturanId)
            ->get()
            ->filter(fn($ak) => $ak->siswa !== null);

        $totalAnggotaRombel = $anggotaAktif->unique('siswa_id')->count();

        $jumlahSiswaPerKelas = $anggotaAktif
            ->groupBy('kelas_id')
            ->map(fn($items) => $items->unique('siswa_id')->count());

        $jumlahLakiPerKelas = $anggotaAktif
            ->filter(fn($ak) => $ak->siswa->jenis_kelamin === 'L')
            ->groupBy('kelas_id')
            ->map(fn($items) => $items->unique('siswa_id')->count());

        $jumlahPerempuanPerKelas = $anggotaAktif
            ->filter(fn($ak) => $ak->siswa->jenis_kelamin === 'P')
            ->groupBy('kelas_id')
            ->map(fn($items) => $items->unique('siswa_id')->count());

        // 3. Pemetaan Wali Kelas aktif per kelas_id
        $waliKelasMap = \App\Models\WaliKelas::with('guru')
            ->where('pengaturan_id', $pengaturanId)
            ->get()
            ->keyBy('kelas_id');

        // 4. Seluruh daftar rombel terurut beserta jumlah siswa & wali kelas
        $daftarKelas = Kelas::with('jurusan')
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get()
            ->map(function ($k) use ($jumlahSiswaPerKelas, $jumlahLakiPerKelas, $jumlahPerempuanPerKelas, $waliKelasMap) {
                $k->jumlah_siswa     = (int) ($jumlahSiswaPerKelas[$k->kelas_id] ?? 0);
                $k->jumlah_laki      = (int) ($jumlahLakiPerKelas[$k->kelas_id] ?? 0);
                $k->jumlah_perempuan = (int) ($jumlahPerempuanPerKelas[$k->kelas_id] ?? 0);
                $k->wali_kelas_nama  = $waliKelasMap->get($k->kelas_id)?->guru?->nama_lengkap;
                return $k;
            });

        // 5. Data Grafik Jumlah Siswa per Jurusan
        $semuaJurusan   = Jurusan::orderBy('konsentrasi_keahlian', 'asc')->get();
        $kelasByJurusan = $daftarKelas->groupBy('jurusan_id');

        $chartJurusan = $semuaJurusan->map(function ($j) use ($kelasByJurusan) {
            $kelasList = $kelasByJurusan->get($j->jurusan_id, collect());
            return [
                'jurusan_id'   => $j->jurusan_id,
                'label'        => $j->konsentrasi_keahlian,
                'jumlah_kelas' => $kelasList->count(),
                'total_siswa'  => $kelasList->sum('jumlah_siswa'),
                'laki'         => $kelasList->sum('jumlah_laki'),
                'perempuan'    => $kelasList->sum('jumlah_perempuan'),
            ];
        })->values();

        // 6. Data Grafik Jumlah Siswa per Kelas
        $chartKelas = $daftarKelas->map(function ($k) {
            return [
                'kelas_id'     => $k->kelas_id,
                'nama_kelas'   => $k->nama_kelas,
                'angkatan'     => (string) ($k->angkatan ?? ''),
                'jurusan_id'   => $k->jurusan_id,
                'nama_jurusan' => $k->jurusan->konsentrasi_keahlian ?? 'Lainnya',
                'total_siswa'  => $k->jumlah_siswa,
                'laki'         => $k->jumlah_laki,
                'perempuan'    => $k->jumlah_perempuan,
            ];
        })->values();

        // 7. Hitung Jumlah Kelas & Total Siswa per Tingkat (hanya kelas yang memiliki siswa)
        $kelasPerTingkat = [
            'X'   => 0,
            'XI'  => 0,
            'XII' => 0,
        ];

        $siswaPerTingkat = [
            'X'   => 0,
            'XI'  => 0,
            'XII' => 0,
        ];

        foreach ($daftarKelas as $k) {
            $jumlahSiswa = (int) ($k->jumlah_siswa ?? 0);

            if ($jumlahSiswa <= 0) {
                continue;
            }

            $angkatan = strtoupper(trim((string) ($k->angkatan ?? '')));

            if ($angkatan === '' && !empty($k->nama_kelas)) {
                if (preg_match('/^(XII|XI|X|12|11|10)\b/i', trim($k->nama_kelas), $match)) {
                    $angkatan = strtoupper($match[1]);
                }
            }

            if (in_array($angkatan, ['X', '10'], true)) {
                $kelasPerTingkat['X']++;
                $siswaPerTingkat['X'] += $jumlahSiswa;
            } elseif (in_array($angkatan, ['XI', '11'], true)) {
                $kelasPerTingkat['XI']++;
                $siswaPerTingkat['XI'] += $jumlahSiswa;
            } elseif (in_array($angkatan, ['XII', '12'], true)) {
                $kelasPerTingkat['XII']++;
                $siswaPerTingkat['XII'] += $jumlahSiswa;
            }
        }

        return view('admin.dashboard', [
            'sekolah'            => Sekolah::with('kepalaSekolah')->first(),
            'totalJurusan'       => $semuaJurusan->count(),
            'totalKelas'         => $daftarKelas->count(),
            'totalSiswaAktif'    => $totalSiswaAktif,
            'totalAnggotaRombel' => $totalAnggotaRombel,
            'pengaturanAktif'    => $pengaturanAktif,
            'daftarKelas'        => $daftarKelas,
            'semuaJurusan'       => $semuaJurusan,
            'chartJurusan'       => $chartJurusan,
            'chartKelas'         => $chartKelas,
            'kelasPerTingkat'    => $kelasPerTingkat,
            'siswaPerTingkat'    => $siswaPerTingkat,
        ]);
    })->name('dashboard');

    // Validasi & Batal Validasi Nilai
    Route::post('/nilai-pilihan/batal-validasi', [NilaiPilihanController::class, 'batalValidasi'])->name('nilai-pilihan.batal-validasi');
    Route::post('/nilai-siswa/batal-validasi', [NilaiSiswaController::class, 'batalValidasi'])->name('nilai-siswa.batal-validasi');

    // Pengaturan & Aktivasi
    Route::resource('pengaturan', PengaturanController::class)->except(['create', 'show', 'edit']);
    Route::post('/pengaturan/{id}/set-aktif', [PengaturanController::class, 'setAktif'])->name('pengaturan.set-aktif');

    // Master Identitas Sekolah & Kepala Sekolah
    Route::resource('sekolah', SekolahController::class)->except(['create', 'show', 'edit']);
    Route::post('/sekolah/kepsek-cepat', [SekolahController::class, 'storeKepsekCepat'])->name('sekolah.kepsek-cepat');
    Route::resource('kepala-sekolah', KepalaSekolahController::class)->except(['create', 'edit']);

    // Master Tugas Tambahan Guru
    Route::resource('tugas-tambahan', TugasTambahanController::class)->except(['create', 'show', 'edit']);

    // Simulasi Demo
    Route::post('/dashboard/demo-simpan', function (Request $request) {
        return back()->with('success', 'Kelas ' . $request->nama_kelas . ' berhasil ditambahkan!');
    });
    Route::delete('/dashboard/demo-hapus', function () {
        return back()->with('success', 'Data kelas berhasil dihapus dari sistem!');
    });
});