<?php

namespace App\Http\Controllers;

use App\Exports\LegerExport;
use App\Models\AnggotaKelas;
use App\Models\KehadiranCatatan;
use App\Models\Kelas;
use App\Models\KelasPilihan;
use App\Models\MataPelajaran;
use App\Models\NilaiEkstrakurikuler;
use App\Models\NilaiKokurikuler;
use App\Models\NilaiPilihan;
use App\Models\NilaiSiswa;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use App\Models\Prestasi;
use App\Models\WaliKelas;
use App\Services\NilaiGabunganService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class LegerController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.leger.index', [
                'pengaturanAktif' => null,
                'daftarKelas'     => collect(),
                'selectedKelas'   => null,
                'leger'           => null,
                'urutkan'         => 'nama',
            ]);
        }

        if ($waliKelas) {
            $daftarKelas = Kelas::with('jurusan')
                ->where('kelas_id', $waliKelas->kelas_id)
                ->get();
            $kelasId = $waliKelas->kelas_id;
        } else {
            $daftarKelas = Kelas::with('jurusan')
                ->orderBy('angkatan', 'asc')
                ->orderBy('nama_kelas', 'asc')
                ->get();
            $kelasId = $request->get('kelas_id');
        }

        $urutkan       = $request->get('urutkan', 'nama');
        $selectedKelas = null;
        $leger         = null;

        if ($kelasId) {
            $selectedKelas = Kelas::with('jurusan')->find($kelasId);
            if ($selectedKelas) {
                $leger = self::susunDataLeger($pengaturanAktif, $selectedKelas, $urutkan);
            }
        }

        return view('admin.leger.index', compact(
            'pengaturanAktif',
            'daftarKelas',
            'selectedKelas',
            'leger',
            'urutkan'
        ));
    }

    public function exportExcel(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mengunduh leger kelas perwalian Anda.');
        }

        $kelas   = Kelas::with('jurusan')->findOrFail($request->kelas_id);
        $urutkan = $request->get('urutkan', 'nama');
        $leger   = self::susunDataLeger($pengaturanAktif, $kelas, $urutkan);

        $namaFile = 'Leger_' . Str::slug($kelas->nama_kelas) . '_' . Str::slug($pengaturanAktif->tahun_ajaran) . '.xlsx';

        return Excel::download(
            new LegerExport($leger, $kelas, $pengaturanAktif),
            $namaFile
        );
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        if ($user && $user->isGuru() && !(method_exists($user, 'punyaAksesModul') && $user->punyaAksesModul('leger_peringkat'))) {
            $wali = $user->waliKelasAktif();
            if (!$wali) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas aktif.');
            }
            return $wali;
        }
        return null;
    }

    public static function susunDataLeger(Pengaturan $pengaturanAktif, Kelas $kelas, string $urutkan = 'nama'): array
    {
        $pengaturanId = $pengaturanAktif->pengaturan_id;
        $kelasId      = $kelas->kelas_id;

        // 1. Wali Kelas
        $waliKelas = WaliKelas::with('guru')
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->first();

        // 2. Daftar Siswa di Kelas (kecuali yang berstatus keluar)
        $anggotaList = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelasId)
            ->where('pengaturan_id', $pengaturanId)
            ->get()
            ->filter(function ($ak) {
                if ($ak->siswa === null) {
                    return false;
                }
                $statusRombel = strtolower(trim((string) ($ak->status_akhir ?? '')));
                $statusSiswa  = strtolower(trim((string) ($ak->siswa->status_siswa ?? '')));

                return $statusRombel !== 'keluar' && $statusSiswa !== 'keluar';
            })
            ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
            ->values();

        $siswaIds = $anggotaList->pluck('siswa_id')->toArray();

        // 3. Ambil Nilai Reguler Gabungan (otomatis rata-rata jika > 1 guru) & Nilai Mapel Pilihan tervalidasi
        $hasilReguler        = NilaiGabunganService::getNilaiRegulerKelas($pengaturanId, $kelasId, $siswaIds);
        $mapelIdsReguler     = collect($hasilReguler['ready_mapel_ids']);
        $nilaiRegulerBySiswa = $hasilReguler['nilai_by_siswa'];

        $semuaNilaiPilihan = NilaiPilihan::with('kelasPilihan.mataPelajaran')
            ->whereHas('kelasPilihan', fn($q) => $q->where('pengaturan_id', $pengaturanId))
            ->where('is_validated', true)
            ->whereIn('siswa_id', $siswaIds)
            ->get();

        $mapelIdsPilihan = $semuaNilaiPilihan->toBase()->map(function ($n) {
            return $n->kelasPilihan?->mata_pelajaran_id
                ?? $n->kelasPilihan?->mapel_id
                ?? $n->kelasPilihan?->mataPelajaran?->id;
        });

        $mapelIds = $mapelIdsReguler
            ->merge($mapelIdsPilihan)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $urutanKelompok = function (?string $kelompok): int {
            $k = strtolower(trim((string) $kelompok));

            if (str_contains($k, 'umum')) return 1;
            if (str_contains($k, 'kejuruan')) return 2;
            if (str_contains($k, 'pilihan')) return 3;
            if (str_contains($k, 'muatan lokal') || str_contains($k, 'mulok')) return 4;

            return 99;
        };

        $mapelAsli = MataPelajaran::whereIn('id', $mapelIds)
            ->orderBy('kode_mapel', 'asc')
            ->get();

        $mapelAgamaList = $mapelAsli->filter(function ($mp) {
            return !empty($mp->agama)
                || str_contains(strtolower($mp->nama_mapel), 'pendidikan agama')
                || str_starts_with(strtoupper($mp->kode_mapel), 'PABP');
        });

        $agamaMapelIds = $mapelAgamaList->pluck('id')->toArray();
        $mapelNonAgama = $mapelAsli->reject(fn($mp) => in_array($mp->id, $agamaMapelIds));

        $daftarMapel = $mapelNonAgama->toBase()->values();
        if ($mapelAgamaList->isNotEmpty()) {
            $kelompokAgama = $mapelAgamaList->first()->kelompok ?: 'Umum';
            $daftarMapel->prepend((object) [
                'id'         => 'PABP',
                'kode_mapel' => 'PABP',
                'nama_mapel' => 'Pendidikan Agama dan Budi Pekerti',
                'kelompok'   => $kelompokAgama,
            ]);
        }

        $daftarMapel = $daftarMapel
            ->sortBy(function ($mp) use ($urutanKelompok) {
                $prioritasPabp = ($mp->id === 'PABP') ? '0' : '1';
                return sprintf('%02d-%s-%s', $urutanKelompok($mp->kelompok), $prioritasPabp, $mp->kode_mapel);
            })
            ->values();

        $mapelPerKelompok = $daftarMapel->groupBy(fn($mp) => $mp->kelompok ?: 'Lainnya');

        // Indeks nilai: [siswa_id][mata_pelajaran_id atau 'PABP'] => Nilai
        $nilaiMap = [];

        foreach ($nilaiRegulerBySiswa as $sId => $mapelNilaiList) {
            foreach ($mapelNilaiList as $mpId => $nilaiObj) {
                $keyMapel = in_array($mpId, $agamaMapelIds) ? 'PABP' : $mpId;
                $nilaiMap[$sId][$keyMapel] = $nilaiObj;
            }
        }

        foreach ($semuaNilaiPilihan as $n) {
            $mpId = $n->kelasPilihan?->mata_pelajaran_id
                ?? $n->kelasPilihan?->mapel_id
                ?? $n->kelasPilihan?->mataPelajaran?->id;

            if (!$mpId) continue;
            $nilaiMap[$n->siswa_id][$mpId] = $n;
        }

        // 4. Kokurikuler
        $kokurikulerMap = NilaiKokurikuler::with('kokurikuler')
            ->where('pengaturan_id', $pengaturanId)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->groupBy('siswa_id');

        // 5. Ekstrakurikuler
        $ekstraMap = NilaiEkstrakurikuler::with('ekstrakurikuler')
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->groupBy('siswa_id');

        // 6. Prestasi Siswa
        $prestasiList = Prestasi::with('siswas')
            ->where('pengaturan_id', $pengaturanId)
            ->whereHas('siswas', fn($q) => $q->whereIn('siswas.id', $siswaIds))
            ->get();

        $prestasiMap = [];
        foreach ($prestasiList as $p) {
            foreach ($p->siswas as $sw) {
                if (in_array($sw->id, $siswaIds)) {
                    $prestasiMap[$sw->id][] = $p;
                }
            }
        }

        // 7. Kehadiran & Catatan Wali Kelas
        $kehadiranMap = KehadiranCatatan::where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->whereIn('siswa_id', $siswaIds)
            ->get()
            ->keyBy('siswa_id');

        // 8. Susun baris per siswa & hitung Jumlah + Rata-rata
        $barisSiswa = [];
        foreach ($anggotaList as $ak) {
            $siswa      = $ak->siswa;
            $nilaiSiswa = $nilaiMap[$siswa->id] ?? [];

            $jumlahNilai = 0;
            $jumlahMapel = 0;
            $detailNilai = [];

            foreach ($daftarMapel as $mp) {
                $n = $nilaiSiswa[$mp->id] ?? null;
                if ($n && $n->nilai_akhir !== null) {
                    $nilaiAngka   = (float) $n->nilai_akhir;
                    $jumlahNilai += $nilaiAngka;
                    $jumlahMapel++;

                    $deskParts = array_filter([
                        $n->deskripsi_tertinggi ?? null,
                        $n->deskripsi_terendah ?? null,
                        $n->deskripsi ?? null,
                    ], fn($v) => trim((string) $v) !== '');

                    $detailNilai[$mp->id] = [
                        'nilai_akhir' => $nilaiAngka,
                        'predikat'    => $n->predikat ?? null,
                        'deskripsi'   => implode(' ', $deskParts),
                    ];
                } else {
                    $detailNilai[$mp->id] = null;
                }
            }

            $rataRata = $jumlahMapel > 0 ? round($jumlahNilai / $jumlahMapel, 2) : 0;

            $barisSiswa[] = [
                'siswa'        => $siswa,
                'nilai'        => $detailNilai,
                'jumlah_nilai' => round($jumlahNilai, 2),
                'jumlah_mapel' => $jumlahMapel,
                'rata_rata'    => $rataRata,
                'peringkat'    => 0,
                'kokurikuler'  => $kokurikulerMap->get($siswa->id, collect()),
                'ekstra'       => $ekstraMap->get($siswa->id, collect()),
                'prestasi'     => collect($prestasiMap[$siswa->id] ?? []),
                'kehadiran'    => $kehadiranMap->get($siswa->id),
            ];
        }

        // 9. Hitung Peringkat
        $rankingList = collect($barisSiswa)
            ->sort(function ($a, $b) {
                if ($b['rata_rata'] <=> $a['rata_rata']) {
                    return $b['rata_rata'] <=> $a['rata_rata'];
                }
                return $b['jumlah_nilai'] <=> $a['jumlah_nilai'];
            })
            ->values();

        $peringkatBySiswa = [];
        foreach ($rankingList as $idx => $item) {
            $peringkatBySiswa[$item['siswa']->id] = $idx + 1;
        }

        foreach ($barisSiswa as &$row) {
            $row['peringkat'] = $peringkatBySiswa[$row['siswa']->id] ?? '-';
        }
        unset($row);

        if ($urutkan === 'peringkat') {
            usort($barisSiswa, fn($a, $b) => $a['peringkat'] <=> $b['peringkat']);
        }

        // 10. Monitoring Validasi Guru Pengampu (Individu & Tim Teaching + Mapel Pilihan Lintas Kelas)
        $monitoringValidasi = self::susunMonitoringValidasi($pengaturanId, $kelasId, $siswaIds, $urutanKelompok);

        return [
            'wali_kelas'          => $waliKelas,
            'daftar_mapel'        => $daftarMapel,
            'mapel_per_kelompok'  => $mapelPerKelompok,
            'baris_siswa'         => $barisSiswa,
            'monitoring_validasi' => $monitoringValidasi,
        ];
    }

    private static function susunMonitoringValidasi(
        int $pengaturanId,
        int $kelasId,
        array $siswaIds,
        callable $urutanKelompok
    ): array {
        $formatNamaGuru = function ($guru): string {
            if (!$guru) {
                return 'Belum ditentukan';
            }
            $depan    = trim((string) ($guru->gelar_depan ?? ''));
            $inti     = trim((string) ($guru->nama_lengkap ?? $guru->nama_guru ?? '-'));
            $belakang = trim((string) ($guru->gelar_belakang ?? ''));

            return trim(($depan ? $depan . ' ' : '') . $inti . ($belakang ? ', ' . $belakang : ''));
        };

        // A. Pembelajaran Reguler / Klasikal pada Kelas Ini
        $pembelajarans = Pembelajaran::with(['mataPelajaran', 'guru'])
            ->where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->get();

        $allPbIds = $pembelajarans->pluck('id')->toArray();

        $validatedPbIds = !empty($allPbIds)
            ? NilaiSiswa::where('pengaturan_id', $pengaturanId)
            ->whereIn('pembelajaran_id', $allPbIds)
            ->where('is_validated', true)
            ->distinct()
            ->pluck('pembelajaran_id')
            ->toArray()
            : [];

        $adaNilaiPbIds = !empty($allPbIds)
            ? NilaiSiswa::where('pengaturan_id', $pengaturanId)
            ->whereIn('pembelajaran_id', $allPbIds)
            ->whereNotNull('nilai_akhir')
            ->distinct()
            ->pluck('pembelajaran_id')
            ->toArray()
            : [];

        $semuaItem = collect();

        foreach ($pembelajarans->groupBy('mata_pelajaran_id') as $mpId => $pbGroup) {
            if (!$mpId) {
                continue;
            }
            $mp = $pbGroup->first()->mataPelajaran;
            if (!$mp) {
                continue;
            }

            $jumlahGuru = $pbGroup->count();
            $isTim      = $jumlahGuru > 1;

            $daftarGuru = $pbGroup->map(function ($pb) use ($formatNamaGuru, $validatedPbIds, $adaNilaiPbIds) {
                $sudahVal = in_array($pb->id, $validatedPbIds, true);
                $adaDraft = in_array($pb->id, $adaNilaiPbIds, true);

                return [
                    'nama_guru'      => $formatNamaGuru($pb->guru),
                    'sudah_validasi' => $sudahVal,
                    'status_label'   => $sudahVal
                        ? 'Sudah Validasi'
                        : ($adaDraft ? 'Draft (Belum Validasi)' : 'Belum Input Nilai'),
                ];
            })->values()->toArray();

            $jumlahSudah = collect($daftarGuru)->where('sudah_validasi', true)->count();
            $semuaSudah  = ($jumlahGuru > 0 && $jumlahSudah === $jumlahGuru);

            $semuaItem->push([
                'kode_mapel'      => $mp->kode_mapel ?? '-',
                'nama_mapel'      => $mp->nama_mapel,
                'kelompok'        => $mp->kelompok ?: 'Umum',
                'urutan_kelompok' => $urutanKelompok($mp->kelompok),
                'is_tim'          => $isTim,
                'tipe_pengampu'   => $isTim ? "Tim ({$jumlahGuru} Guru)" : 'Individu',
                'jumlah_guru'     => $jumlahGuru,
                'jumlah_sudah'    => $jumlahSudah,
                'semua_sudah'     => $semuaSudah,
                'daftar_guru'     => $daftarGuru,
            ]);
        }

        // B. Kelas Mapel Pilihan Lintas Rombel (Tingkat XI / XII yang diikuti siswa kelas ini)
        if (!empty($siswaIds)) {
            $kelasPilihanList = KelasPilihan::with(['mataPelajaran', 'guru'])
                ->where('pengaturan_id', $pengaturanId)
                ->whereHas('anggotas', fn($q) => $q->whereIn('siswa_id', $siswaIds))
                ->get();

            foreach ($kelasPilihanList as $kp) {
                $sudahVal = NilaiPilihan::where('kelas_pilihan_id', $kp->id)
                    ->whereIn('siswa_id', $siswaIds)
                    ->where('is_validated', true)
                    ->exists();

                $adaDraft = !$sudahVal && NilaiPilihan::where('kelas_pilihan_id', $kp->id)
                    ->whereIn('siswa_id', $siswaIds)
                    ->whereNotNull('nilai_akhir')
                    ->exists();

                $namaMapelPilihan = $kp->nama_mapel_pilihan
                    ?: ($kp->mataPelajaran?->nama_mapel ?? 'Mata Pelajaran Pilihan');

                $semuaItem->push([
                    'kode_mapel'      => $kp->mataPelajaran?->kode_mapel ?? 'PIL',
                    'nama_mapel'      => $namaMapelPilihan . ' — ' . $kp->nama_kelas_pilihan,
                    'kelompok'        => 'Pilihan',
                    'urutan_kelompok' => $urutanKelompok('Pilihan'),
                    'is_tim'          => false,
                    'tipe_pengampu'   => 'Individu (Lintas Kelas)',
                    'jumlah_guru'     => 1,
                    'jumlah_sudah'    => $sudahVal ? 1 : 0,
                    'semua_sudah'     => $sudahVal,
                    'daftar_guru'     => [
                        [
                            'nama_guru'      => $formatNamaGuru($kp->guru),
                            'sudah_validasi' => $sudahVal,
                            'status_label'   => $sudahVal
                                ? 'Sudah Validasi'
                                : ($adaDraft ? 'Draft (Belum Validasi)' : 'Belum Input Nilai'),
                        ],
                    ],
                ]);
            }
        }

        $semuaItem = $semuaItem
            ->sortBy(fn($item) => sprintf('%02d-%s-%s', $item['urutan_kelompok'], $item['kode_mapel'], $item['nama_mapel']))
            ->values();

        $belumValidasi = $semuaItem->where('semua_sudah', false)->values();
        $sudahValidasi = $semuaItem->where('semua_sudah', true)->values();

        return [
            'total_mapel'     => $semuaItem->count(),
            'total_belum'     => $belumValidasi->count(),
            'total_sudah'     => $sudahValidasi->count(),
            'belum_validasi'  => $belumValidasi,
            'sudah_validasi'  => $sudahValidasi,
        ];
    }
}
