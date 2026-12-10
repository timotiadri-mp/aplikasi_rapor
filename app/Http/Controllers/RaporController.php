<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\KehadiranCatatan;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\NilaiEkstrakurikuler;
use App\Models\NilaiKokurikuler;
use App\Models\NilaiPilihan;
use App\Models\Pengaturan;
use App\Models\PengaturanMapelTingkat;
use App\Models\PengaturanRapor;
use App\Models\Prestasi;
use App\Models\Siswa;
use App\Models\WaliKelas;
use App\Services\NilaiGabunganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RaporController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas  = $this->resolveWaliKelasOrAdmin();
        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();

        $pengaturanRapor = PengaturanRapor::firstOrCreate(
            ['pengaturan_id' => $pengaturan->pengaturan_id],
            [
                'ukuran_kertas' => 'A4',
                'tempat_rapor'  => 'Badung',
                'tanggal_rapor' => now()->toDateString(),
                'nama_kapital'  => false,
            ]
        );

        if ($waliKelas) {
            $daftarKelas     = Kelas::with('jurusan')->where('kelas_id', $waliKelas->kelas_id)->get();
            $selectedKelasId = $waliKelas->kelas_id;
        } else {
            $daftarKelas     = Kelas::with('jurusan')->orderBy('nama_kelas', 'asc')->get();
            $selectedKelasId = $request->kelas_id ?? $daftarKelas->first()?->kelas_id;
        }

        $kelas        = null;
        $waliKelasObj = null;
        $daftarSiswa  = collect();

        if ($selectedKelasId) {
            $kelas = Kelas::with('jurusan')->where('kelas_id', $selectedKelasId)->first();

            if ($kelas) {
                $waliKelasObj = WaliKelas::with('guru')
                    ->where('pengaturan_id', $pengaturan->pengaturan_id)
                    ->where('kelas_id', $kelas->kelas_id)
                    ->first();

                $anggotaList = AnggotaKelas::with('siswa')
                    ->where('kelas_id', $kelas->kelas_id)
                    ->where('pengaturan_id', $pengaturan->pengaturan_id)
                    ->get()
                    ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
                    ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
                    ->values();

                $siswaIds = $anggotaList->pluck('siswa_id')->toArray();

                $hasilReguler        = NilaiGabunganService::getNilaiRegulerKelas($pengaturan->pengaturan_id, $kelas->kelas_id, $siswaIds);
                $nilaiRegulerBySiswa = $hasilReguler['nilai_by_siswa'];

                // Hitung juga mapel pilihan lintas kelas (XI/XII) yang sudah memiliki nilai akhir
                $pilihanCountBySiswa = NilaiPilihan::whereHas('kelasPilihan', fn($q) => $q->where('pengaturan_id', $pengaturan->pengaturan_id))
                    ->whereNotNull('nilai_akhir')
                    ->whereIn('siswa_id', $siswaIds)
                    ->get()
                    ->groupBy('siswa_id')
                    ->map(fn($items) => $items->count());

                // Hitung juga mapel pilihan lintas kelas (XI/XII) yang sudah tervalidasi
                $pilihanCountBySiswa = NilaiPilihan::whereHas('kelasPilihan', fn($q) => $q->where('pengaturan_id', $pengaturan->pengaturan_id))
                    ->where('is_validated', true)
                    ->whereIn('siswa_id', $siswaIds)
                    ->get()
                    ->groupBy('siswa_id')
                    ->map(fn($items) => $items->count());

                $kehadiranIds = KehadiranCatatan::where('pengaturan_id', $pengaturan->pengaturan_id)
                    ->where('kelas_id', $kelas->kelas_id)
                    ->whereIn('siswa_id', $siswaIds)
                    ->pluck('siswa_id')
                    ->toArray();

                $daftarSiswa = $anggotaList->map(function ($ak, $idx) use ($nilaiRegulerBySiswa, $pilihanCountBySiswa, $kehadiranIds) {
                    $siswa       = $ak->siswa;
                    $jmlReguler  = count($nilaiRegulerBySiswa[$siswa->id] ?? []);
                    $jmlPilihan  = (int) ($pilihanCountBySiswa[$siswa->id] ?? 0);

                    return (object) [
                        'no_absen'      => $idx + 1,
                        'siswa'         => $siswa,
                        'jumlah_mapel'  => $jmlReguler + $jmlPilihan,
                        'ada_kehadiran' => in_array($siswa->id, $kehadiranIds),
                    ];
                });
            }
        }

        return view('admin.rapor.index', [
            'pengaturan'      => $pengaturan,
            'pengaturanRapor' => $pengaturanRapor,
            'daftarKelas'     => $daftarKelas,
            'selectedKelasId' => $selectedKelasId,
            'kelas'           => $kelas,
            'waliKelas'       => $waliKelasObj,
            'daftarSiswa'     => $daftarSiswa,
        ]);
    }

    public function cetakSiswa(Request $request, $siswaId)
    {
        $waliKelas = $this->resolveWaliKelasOrAdmin();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mencetak rapor siswa di kelas perwalian Anda.');
        }

        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();
        $kelas      = Kelas::with('jurusan')->where('kelas_id', $request->kelas_id)->firstOrFail();
        $siswa      = Siswa::findOrFail($siswaId);

        if ($waliKelas) {
            $terdaftar = AnggotaKelas::where('pengaturan_id', $pengaturan->pengaturan_id)
                ->where('kelas_id', $kelas->kelas_id)
                ->where('siswa_id', $siswa->id)
                ->exists();
            if (!$terdaftar) {
                abort(403, 'Peserta didik tersebut tidak terdaftar di kelas perwalian Anda.');
            }
        }

        $pengaturanRapor = PengaturanRapor::firstOrCreate(
            ['pengaturan_id' => $pengaturan->pengaturan_id],
            [
                'ukuran_kertas' => 'A4',
                'tempat_rapor'  => 'Badung',
                'tanggal_rapor' => now()->toDateString(),
                'nama_kapital'  => false,
            ]
        );

        $dataRaporList = [
            $this->susunDataRaporSiswa($pengaturan, $pengaturanRapor, $kelas, $siswa),
        ];

        return view('admin.rapor.cetak', [
            'pengaturan'      => $pengaturan,
            'pengaturanRapor' => $pengaturanRapor,
            'kelas'           => $kelas,
            'dataRaporList'   => $dataRaporList,
            'modeCetak'       => 'satuan',
        ]);
    }

    public function cetakKelas($kelasId)
    {
        $waliKelas = $this->resolveWaliKelasOrAdmin();

        if ($waliKelas && (int) $kelasId !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mencetak rapor kelas perwalian Anda.');
        }

        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();
        $kelas      = Kelas::with('jurusan')->where('kelas_id', $kelasId)->firstOrFail();

        $pengaturanRapor = PengaturanRapor::firstOrCreate(
            ['pengaturan_id' => $pengaturan->pengaturan_id],
            [
                'ukuran_kertas' => 'A4',
                'tempat_rapor'  => 'Badung',
                'tanggal_rapor' => now()->toDateString(),
                'nama_kapital'  => false,
            ]
        );

        $anggotaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelas->kelas_id)
            ->where('pengaturan_id', $pengaturan->pengaturan_id)
            ->get()
            ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
            ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
            ->values();

        $dataRaporList = [];
        foreach ($anggotaList as $ak) {
            $dataRaporList[] = $this->susunDataRaporSiswa($pengaturan, $pengaturanRapor, $kelas, $ak->siswa);
        }

        return view('admin.rapor.cetak', [
            'pengaturan'      => $pengaturan,
            'pengaturanRapor' => $pengaturanRapor,
            'kelas'           => $kelas,
            'dataRaporList'   => $dataRaporList,
            'modeCetak'       => 'kelas',
        ]);
    }

    public function downloadPdfKelas($kelasId)
    {
        $waliKelas = $this->resolveWaliKelasOrAdmin();

        if ($waliKelas && (int) $kelasId !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mengunduh PDF rapor kelas perwalian Anda.');
        }

        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();
        $kelas      = Kelas::with('jurusan')->where('kelas_id', $kelasId)->firstOrFail();

        $pengaturanRapor = PengaturanRapor::firstOrCreate(
            ['pengaturan_id' => $pengaturan->pengaturan_id],
            [
                'ukuran_kertas' => 'A4',
                'tempat_rapor'  => 'Badung',
                'tanggal_rapor' => now()->toDateString(),
                'nama_kapital'  => false,
            ]
        );

        $anggotaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelas->kelas_id)
            ->where('pengaturan_id', $pengaturan->pengaturan_id)
            ->get()
            ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
            ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
            ->values();

        if ($anggotaList->isEmpty()) {
            return back()->with('error', 'Belum ada peserta didik terdaftar di kelas ini.');
        }

        $dataRaporList = [];
        foreach ($anggotaList as $ak) {
            $dataRaporList[] = $this->susunDataRaporSiswa($pengaturan, $pengaturanRapor, $kelas, $ak->siswa);
        }

        $pdf = Pdf::loadView('admin.rapor.cetak', [
            'pengaturan'      => $pengaturan,
            'pengaturanRapor' => $pengaturanRapor,
            'kelas'           => $kelas,
            'dataRaporList'   => $dataRaporList,
            'modeCetak'       => 'kelas',
            'isPdf'           => true,
        ]);

        if ($pengaturanRapor->ukuran_kertas === 'F4') {
            $pdf->setPaper([0, 0, 609.45, 935.43], 'portrait');
        } else {
            $pdf->setPaper('a4', 'portrait');
        }

        $namaFile = 'Rapor_'
            . Str::slug($kelas->nama_kelas) . '_'
            . Str::slug($pengaturan->semester ?? 'semester') . '_'
            . Str::slug($pengaturan->tahun_ajaran ?? 'ta') . '.pdf';

        return $pdf->download($namaFile);
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && !(method_exists($user, 'punyaAksesModul') && $user->punyaAksesModul('cetak_rapor'))) {
            $wali = $user->waliKelasAktif();
            if (!$wali) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas aktif.');
            }
            return $wali;
        }
        return null;
    }

    private function isSiswaKeluar($ak): bool
    {
        if (!$ak || !$ak->siswa) {
            return true;
        }

        $statusRombel = strtolower(trim((string) ($ak->status_akhir ?? '')));
        $statusSiswa  = strtolower(trim((string) ($ak->siswa->status_siswa ?? '')));

        return $statusRombel === 'keluar' || $statusSiswa === 'keluar';
    }

    private function susunDataRaporSiswa(
        Pengaturan $pengaturan,
        PengaturanRapor $pengaturanRapor,
        Kelas $kelas,
        Siswa $siswa
    ): array {
        $pengaturanId = $pengaturan->pengaturan_id;
        $kelasId      = $kelas->kelas_id;

        // 1. Deteksi Tingkat (X, XI, XII) & Fase (E / F)
        $tingkatRaw = strtoupper(trim((string) ($kelas->tingkat ?? $kelas->angkatan ?? '')));
        if (!in_array($tingkatRaw, ['X', 'XI', 'XII'])) {
            $namaKelasUpper = strtoupper(trim((string) $kelas->nama_kelas));
            if (str_starts_with($namaKelasUpper, 'XII') || $tingkatRaw === '12') {
                $tingkatRaw = 'XII';
            } elseif (str_starts_with($namaKelasUpper, 'XI') || $tingkatRaw === '11') {
                $tingkatRaw = 'XI';
            } else {
                $tingkatRaw = 'X';
            }
        }
        $fase = ($tingkatRaw === 'X') ? 'E' : 'F';

        // 2. Pengaturan Urutan & Aktif Mapel per Tingkat
        $settingTingkat = PengaturanMapelTingkat::where('tingkat', $tingkatRaw)
            ->get()
            ->keyBy('mata_pelajaran_id');

        // 3. Ambil Nilai Pilihan lintas kelas tervalidasi (selaras dengan Leger)
        $nilaiPilihan = NilaiPilihan::with('kelasPilihan.mataPelajaran')
            ->whereHas('kelasPilihan', fn($q) => $q->where('pengaturan_id', $pengaturanId))
            ->where('is_validated', true)
            ->where('siswa_id', $siswa->id)
            ->get();

        // 3. Ambil Nilai Pilihan lintas kelas (umumnya Tingkat XI & XII dari KelasPilihan)
        // $nilaiPilihan = NilaiPilihan::with('kelasPilihan.mataPelajaran')
        //     ->whereHas('kelasPilihan', fn($q) => $q->where('pengaturan_id', $pengaturanId))
        //     ->whereNotNull('nilai_akhir')
        //     ->where('siswa_id', $siswa->id)
        //     ->get();

        $namaMapelPilihanLower = $nilaiPilihan
            ->map(fn($n) => mb_strtolower(trim((string) ($n->kelasPilihan?->nama_mapel_pilihan ?? ''))))
            ->filter()
            ->unique()
            ->toArray();

        $idMapelPilihan = $nilaiPilihan
            ->map(fn($n) => $n->kelasPilihan?->mata_pelajaran_id ?? $n->kelasPilihan?->mapel_id ?? $n->kelasPilihan?->mataPelajaran?->id)
            ->filter()
            ->unique()
            ->toArray();

        // 4. Ambil Nilai Pembelajaran Kelas (termasuk Mapel Pilihan Tingkat X yang diikuti per rombel)
        $hasilReguler    = NilaiGabunganService::getNilaiRegulerKelas($pengaturanId, $kelasId, [$siswa->id]);
        $nilaiRegulerMap = $hasilReguler['nilai_by_siswa'][$siswa->id] ?? [];
        $mapelMasterMap  = !empty($nilaiRegulerMap)
            ? MataPelajaran::whereIn('id', array_keys($nilaiRegulerMap))->get()->keyBy('id')
            : collect();

        $itemsMapel = collect();

        foreach ($nilaiRegulerMap as $mpId => $n) {
            $mp = $mapelMasterMap->get($mpId);
            if (!$mp) continue;

            // Lewati hanya jika mapel pilihan ini sudah tercatat dari KelasPilihan lintas rombel (XI/XII)
            if (
                in_array($mp->id, $idMapelPilihan) ||
                in_array(mb_strtolower(trim((string) $mp->nama_mapel)), $namaMapelPilihanLower)
            ) {
                continue;
            }

            $cfg = $settingTingkat->get($mp->id);
            if ($cfg && !$cfg->is_active) continue;

            if (!empty($mp->agama) && !empty($siswa->agama)) {
                $kelompokKristen = ['kristen', 'protestan'];
                $agamaMapelLower = strtolower(trim((string) $mp->agama));
                $agamaSiswaLower = strtolower(trim((string) $siswa->agama));
                $cocokKristen    = in_array($agamaMapelLower, $kelompokKristen, true) && in_array($agamaSiswaLower, $kelompokKristen, true);

                if (!$cocokKristen && strcasecmp(trim((string) $mp->agama), trim((string) $siswa->agama)) !== 0) {
                    continue;
                }
            }

            $itemsMapel->push((object) [
                'mapel'               => $mp,
                'nama_mapel_pilihan'  => null,
                'no_urut'             => $cfg ? $cfg->no_urut : ($mp->no_urut ?? 99),
                'nilai_akhir'         => $n->nilai_akhir,
                'deskripsi_tertinggi' => $n->deskripsi_tertinggi,
                'deskripsi_terendah'  => $n->deskripsi_terendah,
            ]);
        }

        foreach ($nilaiPilihan as $n) {
            $mpId = $n->kelasPilihan?->mata_pelajaran_id
                ?? $n->kelasPilihan?->mapel_id
                ?? $n->kelasPilihan?->mataPelajaran?->id;

            $mp = $n->kelasPilihan?->mataPelajaran
                ?? ($mpId ? MataPelajaran::find($mpId) : null);

            if (!$mp) continue;

            $cfg = $settingTingkat->get($mp->id);

            $itemsMapel->push((object) [
                'mapel'               => $mp,
                'nama_mapel_pilihan'  => $n->kelasPilihan?->nama_mapel_pilihan,
                'no_urut'             => $cfg ? $cfg->no_urut : ($mp->no_urut ?? 99),
                'nilai_akhir'         => $n->nilai_akhir,
                'deskripsi_tertinggi' => $n->deskripsi_tertinggi,
                'deskripsi_terendah'  => $n->deskripsi_terendah,
            ]);
        }

        $infoKelompok = function (?string $kelompok): array {
            $k = strtolower(trim((string) $kelompok));
            if (str_contains($k, 'umum')) return [1, 'Mata Pelajaran Umum'];
            if (str_contains($k, 'kejuruan')) return [2, 'Mata Pelajaran Kejuruan'];
            if (str_contains($k, 'pilihan')) return [3, 'Mata Pelajaran Pilihan'];
            if (str_contains($k, 'muatan lokal') || str_contains($k, 'mulok')) return [4, 'Muatan Lokal'];
            return [99, $kelompok ?: 'Lainnya'];
        };

        $itemsMapel = $itemsMapel
            ->map(function ($item) use ($infoKelompok) {
                [$prio, $label] = $infoKelompok($item->mapel->kelompok);
                $item->prio_kelompok  = $prio;
                $item->label_kelompok = $label;
                return $item;
            })
            ->sortBy(fn($item) => sprintf('%02d-%04d-%s', $item->prio_kelompok, $item->no_urut, $item->mapel->kode_mapel))
            ->values();

        $nilaiPerKelompok = $itemsMapel->groupBy('label_kelompok');

        // 5. Kokurikuler, Ekstrakurikuler, Prestasi, Kehadiran & Catatan
        $kokurikuler = NilaiKokurikuler::with('kokurikuler')
            ->where('pengaturan_id', $pengaturanId)
            ->where('siswa_id', $siswa->id)
            ->get();

        $ekstrakurikuler = NilaiEkstrakurikuler::with('ekstrakurikuler')
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->where('siswa_id', $siswa->id)
            ->get();

        $prestasi = Prestasi::where('pengaturan_id', $pengaturanId)
            ->whereHas('siswas', fn($q) => $q->where('siswas.id', $siswa->id))
            ->get();

        $kehadiran = KehadiranCatatan::where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->where('siswa_id', $siswa->id)
            ->first();

        // 6. Wali Kelas & Kepala Sekolah
        $waliKelas = WaliKelas::with('guru')
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->first();

        $guru     = $waliKelas?->guru;
        $namaWali = '-';
        if ($guru) {
            $depan    = trim((string) ($guru->gelar_depan ?? ''));
            $inti     = trim((string) ($guru->nama_lengkap ?? $guru->nama_guru ?? ''));
            $belakang = trim((string) ($guru->gelar_belakang ?? ''));
            $namaWali = trim(($depan ? $depan . ' ' : '') . $inti . ($belakang ? ', ' . $belakang : ''));
        }

        return [
            'siswa'              => $siswa,
            'nama_tampil'        => $pengaturanRapor->formatNamaSiswa($siswa->nama_lengkap),
            'fase'               => $fase,
            'nilai_per_kelompok' => $nilaiPerKelompok,
            'kokurikuler'        => $kokurikuler,
            'ekstrakurikuler'    => $ekstrakurikuler,
            'prestasi'           => $prestasi,
            'kehadiran'          => $kehadiran,
            'nama_wali_kelas'    => $namaWali,
            'nip_wali_kelas'     => $guru->nip ?? '-',
        ];
    }
}
