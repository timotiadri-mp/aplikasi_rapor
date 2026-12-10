<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Ekstrakurikuler;
use App\Models\Kelas;
use App\Models\NilaiEkstrakurikuler;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class NilaiEkstrakurikulerController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.nilai_ekstrakurikuler.index', [
                'pengaturanAktif' => null,
                'daftarKelas'     => collect(),
                'daftarEkstra'    => collect(),
                'selectedKelas'   => null,
                'daftarSiswa'     => collect(),
                'ekstraPerSiswa'  => collect(),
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

        $daftarEkstra = Ekstrakurikuler::orderBy('nama_ekstra', 'asc')->get();

        $selectedKelas  = null;
        $daftarSiswa    = collect();
        $ekstraPerSiswa = collect();

        if ($kelasId) {
            $selectedKelas = Kelas::with('jurusan')->find($kelasId);

            if ($selectedKelas) {
                $daftarSiswa = AnggotaKelas::with('siswa')
                    ->where('kelas_id', $selectedKelas->kelas_id)
                    ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->get()
                    ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
                    ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
                    ->values();

                $ekstraPerSiswa = NilaiEkstrakurikuler::with('ekstrakurikuler')
                    ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('kelas_id', $selectedKelas->kelas_id)
                    ->get()
                    ->groupBy('siswa_id');
            }
        }

        return view('admin.nilai_ekstrakurikuler.index', compact(
            'pengaturanAktif',
            'daftarKelas',
            'daftarEkstra',
            'selectedKelas',
            'daftarSiswa',
            'ekstraPerSiswa'
        ));
    }

    public function store(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
            'ekstra'   => ['nullable', 'array'],
        ]);

        $kelasId = (int) $request->kelas_id;

        if ($waliKelas && $kelasId !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat menyimpan nilai ekstrakurikuler untuk kelas perwalian Anda.');
        }

        $inputData = $request->input('ekstra', []);

        $siswaIdsKelas = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelasId)
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->get()
            ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
            ->pluck('siswa_id')
            ->toArray();

        DB::beginTransaction();
        try {
            $totalBaris = 0;

            foreach ($siswaIdsKelas as $siswaId) {
                $items = $inputData[$siswaId] ?? [];

                NilaiEkstrakurikuler::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('kelas_id', $kelasId)
                    ->where('siswa_id', $siswaId)
                    ->delete();

                $ekstraDiproses = [];

                foreach ($items as $item) {
                    $ekstraId = isset($item['ekstrakurikuler_id']) ? (int) $item['ekstrakurikuler_id'] : 0;
                    if ($ekstraId <= 0 || in_array($ekstraId, $ekstraDiproses)) {
                        continue;
                    }

                    $predikat = in_array($item['predikat'] ?? '', ['Sangat Baik', 'Baik', 'Cukup', 'Kurang'])
                        ? $item['predikat']
                        : 'Baik';

                    $keterangan = isset($item['keterangan'])
                        ? trim(strip_tags((string) $item['keterangan']))
                        : null;

                    NilaiEkstrakurikuler::create([
                        'pengaturan_id'      => $pengaturanAktif->pengaturan_id,
                        'kelas_id'           => $kelasId,
                        'siswa_id'           => $siswaId,
                        'ekstrakurikuler_id' => $ekstraId,
                        'predikat'           => $predikat,
                        'keterangan'         => $keterangan !== '' ? $keterangan : null,
                    ]);

                    $ekstraDiproses[] = $ekstraId;
                    $totalBaris++;
                }
            }

            DB::commit();

            $redirectUrl = $waliKelas
                ? route('guru.wali-kelas.ekskul.index')
                : route('nilai-ekstrakurikuler.index', ['kelas_id' => $kelasId]);

            return redirect($redirectUrl)
                ->with('success', "Berhasil menyimpan {$totalBaris} data ekstrakurikuler siswa!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan data ekstrakurikuler: ' . $e->getMessage());
        }
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        $punyaAksesEkstra = $user
            && method_exists($user, 'punyaAksesModul')
            && ($user->punyaAksesModul('nilai_ekstrakurikuler') || $user->punyaAksesModul('ekstrakurikuler'));

        if ($user && $user->isGuru() && !$punyaAksesEkstra) {
            $waliKelas = $user->waliKelasAktif();
            if (!$waliKelas) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas aktif.');
            }
            return $waliKelas;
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
}