<?php

namespace App\Http\Controllers;

use App\Exports\RekapPeringkatExport;
use App\Models\Kelas;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class PeringkatController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.peringkat.index', [
                'pengaturanAktif' => null,
                'daftarKelas'     => collect(),
                'selectedKelas'   => null,
                'dataPeringkat'   => [],
                'waliKelasObj'    => null,
                'urutkan'         => 'peringkat',
                'isWaliKelas'     => (bool) $waliKelas,
            ]);
        }

        if ($waliKelas) {
            // Wali Kelas: otomatis memilih kelas perwaliannya
            $daftarKelas = Kelas::with('jurusan')
                ->where('kelas_id', $waliKelas->kelas_id)
                ->get();
            $kelasId = $waliKelas->kelas_id;
        } else {
            // Admin: bebas memilih seluruh kelas
            $daftarKelas = Kelas::with('jurusan')
                ->orderBy('angkatan', 'asc')
                ->orderBy('nama_kelas', 'asc')
                ->get();
            $kelasId = $request->get('kelas_id');
        }

        $urutkan       = $request->get('urutkan', 'peringkat'); // default 'peringkat'
        $selectedKelas = null;
        $dataPeringkat = [];
        $waliKelasObj  = null;

        if ($kelasId) {
            $selectedKelas = Kelas::with('jurusan')->find($kelasId);
            if ($selectedKelas) {
                $leger         = LegerController::susunDataLeger($pengaturanAktif, $selectedKelas, $urutkan);
                $dataPeringkat = $leger['baris_siswa'];
                $waliKelasObj  = $leger['wali_kelas'];
            }
        }

        return view('admin.peringkat.index', [
            'pengaturanAktif' => $pengaturanAktif,
            'daftarKelas'     => $daftarKelas,
            'selectedKelas'   => $selectedKelas,
            'dataPeringkat'   => $dataPeringkat,
            'waliKelasObj'    => $waliKelasObj,
            'urutkan'         => $urutkan,
            'isWaliKelas'     => (bool) $waliKelas,
        ]);
    }

    public function exportExcel(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mengunduh rekap peringkat kelas perwalian Anda.');
        }

        $kelas   = Kelas::with('jurusan')->findOrFail($request->kelas_id);
        $urutkan = $request->get('urutkan', 'peringkat');
        $leger   = LegerController::susunDataLeger($pengaturanAktif, $kelas, $urutkan);

        $namaFile = 'Rekap_Peringkat_' . Str::slug($kelas->nama_kelas) . '_' . Str::slug($pengaturanAktif->tahun_ajaran) . '.xlsx';

        return Excel::download(
            new RekapPeringkatExport($leger['baris_siswa'], $kelas, $pengaturanAktif, $leger['wali_kelas']),
            $namaFile
        );
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        if ($user && $user->isGuru()) {
            $wali = $user->waliKelasAktif();
            if (!$wali) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas aktif.');
            }
            return $wali;
        }
        return null;
    }
}