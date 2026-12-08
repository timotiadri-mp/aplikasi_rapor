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
        $guru            = $user->guru;
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        $daftarMengajarReguler = collect();
        $daftarMengajarPilihan = collect();
        $waliKelas             = null;
        $jumlahSiswaPerwalian  = 0;

        $totalKelasDiampu = 0;
        $totalKelasSelesai = 0;

        if ($guru && $pengaturanAktif) {
            $pengaturanId = $pengaturanAktif->pengaturan_id;

            // 1. Ambil Plotting Mata Pelajaran Reguler yang diampu guru ini
            $pembelajarans = Pembelajaran::with(['kelas', 'mataPelajaran'])
                ->where('pengaturan_id', $pengaturanId)
                ->where('guru_id', $guru->id)
                ->get()
                ->sortBy(fn($p) => ($p->kelas->nama_kelas ?? '') . '-' . ($p->mataPelajaran->nama_mapel ?? ''))
                ->values();

            foreach ($pembelajarans as $pb) {
                $totalSiswa = AnggotaKelas::where('pengaturan_id', $pengaturanId)
                    ->where('kelas_id', $pb->kelas_id)
                    ->count();

                $sudahDinilai = NilaiSiswa::where('pengaturan_id', $pengaturanId)
                    ->where('pembelajaran_id', $pb->getKey())
                    ->whereNotNull('nilai_akhir')
                    ->count();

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
            $kelasPilihans = KelasPilihan::with('mataPelajaran')
                ->withCount('anggotas')
                ->where('pengaturan_id', $pengaturanId)
                ->where('guru_id', $guru->id)
                ->orderBy('angkatan')
                ->orderBy('nama_kelas_pilihan')
                ->get();

            foreach ($kelasPilihans as $kp) {
                $totalSiswa = (int) $kp->anggotas_count;

                $sudahDinilai = NilaiPilihan::where('kelas_pilihan_id', $kp->id)
                    ->whereNotNull('nilai_akhir')
                    ->count();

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

            // 3. Cek apakah guru ini juga merupakan Wali Kelas pada TA Aktif
            $waliKelas = $user->waliKelasAktif();
            if ($waliKelas) {
                $jumlahSiswaPerwalian = AnggotaKelas::where('pengaturan_id', $pengaturanId)
                    ->where('kelas_id', $waliKelas->kelas_id)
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
}
