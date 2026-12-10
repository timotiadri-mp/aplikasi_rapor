<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\KelasPilihan;
use App\Models\NilaiPilihan;
use App\Models\NilaiSiswa;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\Auth;

class GuruDashboardController extends Controller
{
    public function index()
    {
        $user            = Auth::user();
        $guru            = $user->guru ?? (method_exists($user, 'getGuruProfil') ? $user->getGuruProfil() : null);
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        $daftarMengajarReguler = collect();
        $daftarMengajarPilihan = collect();
        $waliKelas             = null;
        $jumlahSiswaPerwalian  = 0;

        $totalKelasDiampu  = 0;
        $totalKelasSelesai = 0;

        if ($guru && $pengaturanAktif) {
            $pengaturanId = $pengaturanAktif->pengaturan_id;
            $waliKelas    = $user->waliKelasAktif();

            // 1. Ambil Plotting Mata Pelajaran Reguler yang diampu guru ini
            $pembelajarans = Pembelajaran::with(['kelas', 'mataPelajaran'])
                ->where('pengaturan_id', $pengaturanId)
                ->where('guru_id', $guru->id)
                ->get()
                ->sortBy(fn($p) => ($p->kelas->nama_kelas ?? '') . '-' . ($p->mataPelajaran->nama_mapel ?? ''))
                ->values();

            // Kumpulkan seluruh kelas_id (mapel diampu + kelas perwalian) untuk 1x query AnggotaKelas
            $semuaKelasIds = $pembelajarans->pluck('kelas_id')
                ->when($waliKelas, fn($c) => $c->push($waliKelas->kelas_id))
                ->filter()
                ->unique()
                ->values();

            $anggotaAktifPerKelas = AnggotaKelas::with('siswa')
                ->where('pengaturan_id', $pengaturanId)
                ->whereIn('kelas_id', $semuaKelasIds)
                ->get()
                ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
                ->groupBy('kelas_id');

            foreach ($pembelajarans as $pb) {
                $agamaMapel = $pb->mataPelajaran->agama ?? null;

                $siswaAktifIds = $anggotaAktifPerKelas
                    ->get($pb->kelas_id, collect())
                    ->filter(fn($ak) => $this->cocokAgama($ak->siswa->agama ?? null, $agamaMapel))
                    ->pluck('siswa_id')
                    ->unique()
                    ->values();

                $totalSiswa = $siswaAktifIds->count();

                $sudahDinilai = $totalSiswa > 0
                    ? NilaiSiswa::where('pengaturan_id', $pengaturanId)
                    ->where('pembelajaran_id', $pb->getKey())
                    ->whereIn('siswa_id', $siswaAktifIds)
                    ->whereNotNull('nilai_akhir')
                    ->count()
                    : 0;

                $persen = $totalSiswa > 0 ? min(100, (int) round(($sudahDinilai / $totalSiswa) * 100)) : 0;

                if ($totalSiswa > 0 && $sudahDinilai >= $totalSiswa) {
                    $totalKelasSelesai++;
                }

                $daftarMengajarReguler->push((object) [
                    'id'            => $pb->getKey(),
                    'kelas_id'      => $pb->kelas_id,
                    'nama_kelas'    => $pb->kelas->nama_kelas ?? '-',
                    'nama_mapel'    => $pb->mataPelajaran->nama_mapel ?? '-',
                    'kode_mapel'    => $pb->mataPelajaran->kode_mapel ?? '-',
                    'kelompok'      => $pb->mataPelajaran->kelompok ?? 'Umum',
                    'total_siswa'   => $totalSiswa,
                    'sudah_dinilai' => $sudahDinilai,
                    'persen'        => $persen,
                ]);
            }

            // 2. Ambil Kelas Mata Pelajaran Pilihan yang diampu guru ini
            $kelasPilihans = KelasPilihan::with(['mataPelajaran', 'anggotas.siswa'])
                ->where('pengaturan_id', $pengaturanId)
                ->where('guru_id', $guru->id)
                ->orderBy('angkatan')
                ->orderBy('nama_kelas_pilihan')
                ->get();

            foreach ($kelasPilihans as $kp) {
                $siswaPilihanIds = $kp->anggotas
                    ->filter(function ($agg) {
                        if (!$agg->siswa) {
                            return false;
                        }
                        $statusSiswa = strtolower(trim((string) ($agg->siswa->status_siswa ?? '')));
                        return $statusSiswa !== 'keluar';
                    })
                    ->pluck('siswa_id')
                    ->unique()
                    ->values();

                $totalSiswa = $siswaPilihanIds->count();

                $sudahDinilai = $totalSiswa > 0
                    ? NilaiPilihan::where('kelas_pilihan_id', $kp->id)
                    ->whereIn('siswa_id', $siswaPilihanIds)
                    ->whereNotNull('nilai_akhir')
                    ->count()
                    : 0;

                $persen = $totalSiswa > 0 ? min(100, (int) round(($sudahDinilai / $totalSiswa) * 100)) : 0;

                if ($totalSiswa > 0 && $sudahDinilai >= $totalSiswa) {
                    $totalKelasSelesai++;
                }

                $daftarMengajarPilihan->push((object) [
                    'id'                 => $kp->id,
                    'nama_kelas_pilihan' => $kp->nama_kelas_pilihan,
                    'angkatan'           => $kp->angkatan,
                    'nama_mapel_pilihan' => $kp->nama_mapel_pilihan ?: ($kp->mataPelajaran->nama_mapel ?? '-'),
                    'kode_mapel'         => $kp->mataPelajaran->kode_mapel ?? 'MPP',
                    'total_siswa'        => $totalSiswa,
                    'sudah_dinilai'      => $sudahDinilai,
                    'persen'             => $persen,
                ]);
            }

            $totalKelasDiampu = $daftarMengajarReguler->count() + $daftarMengajarPilihan->count();

            // 3. Hitung jumlah siswa aktif kelas perwalian (kecualikan siswa keluar)
            if ($waliKelas) {
                $jumlahSiswaPerwalian = $anggotaAktifPerKelas
                    ->get($waliKelas->kelas_id, collect())
                    ->pluck('siswa_id')
                    ->unique()
                    ->count();
            }
        }

        return view('guru.dashboard', compact(
            'user',
            'guru',
            'pengaturanAktif',
            'daftarMengajarReguler',
            'daftarMengajarPilihan',
            'waliKelas',
            'jumlahSiswaPerwalian',
            'totalKelasDiampu',
            'totalKelasSelesai'
        ));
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

    private function cocokAgama(?string $agamaSiswa, ?string $agamaMapel): bool
    {
        $mapel = trim((string) $agamaMapel);
        if ($mapel === '') {
            return true;
        }

        $siswa = trim((string) $agamaSiswa);
        if ($siswa === '') {
            return false;
        }

        $kelompokKristen = ['kristen', 'protestan'];
        if (in_array(strtolower($mapel), $kelompokKristen, true) && in_array(strtolower($siswa), $kelompokKristen, true)) {
            return true;
        }

        return strcasecmp($siswa, $mapel) === 0;
    }
}
