<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Pengaturan;
use App\Models\AnggotaKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnggotaKelasController extends Controller
{
    // 1. Tampilkan daftar kelas untuk dipilih (berdasarkan Pengaturan Aktif)
    public function index()
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        if (!$pengaturanAktif) {
            return redirect()->route('dashboard')->with('error', 'Silakan aktifkan Tahun Pelajaran terlebih dahulu!');
        }

        // Ambil kelas beserta jumlah anggota di tahun ajaran aktif
        $kelas = Kelas::with('jurusan')
            ->withCount(['anggota' => function($query) use ($pengaturanAktif) {
                $query->where('pengaturan_id', $pengaturanAktif->pengaturan_id);
            }])
            ->orderBy('nama_kelas', 'asc')
            ->get();

        return view('admin.anggota_kelas.index', compact('kelas', 'pengaturanAktif'));

        
    }

    // 2. Kelola anggota di dalam kelas spesifik
    public function manage($kelas_id)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        $kelas = Kelas::with('jurusan')->findOrFail($kelas_id);

        // Siswa yang SUDAH ada di kelas ini pada TA Aktif
        $anggotaTerdaftar = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelas_id)
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->get();

        // Cari ID siswa yang sudah terdaftar di kelas MANAPUN pada TA Aktif
        $idSiswaSudahDikelas = AnggotaKelas::where('pengaturan_id', $pengaturanAktif->pengaturan_id)->pluck('siswa_id');

        // Siswa TERSEDIA (Status Aktif & Belum Masuk Kelas di TA Aktif)
        $siswaTersedia = Siswa::where('status_siswa', 'aktif')
            ->whereNotIn('id', $idSiswaSudahDikelas)
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        return view('admin.anggota_kelas.manage', compact('kelas', 'pengaturanAktif', 'anggotaTerdaftar', 'siswaTersedia'));
    }

    // 3. Simpan siswa terpilih ke kelas (Checkbox submit)
    public function store(Request $request, $kelas_id)
    {
        $request->validate([
            'siswa_ids'   => 'required|array',
            'siswa_ids.*' => 'exists:siswas,id'
        ], [
            'siswa_ids.required' => 'Pilih minimal satu siswa untuk dimasukkan ke kelas.'
        ]);

        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        foreach ($request->siswa_ids as $siswa_id) {
            AnggotaKelas::create([
                'siswa_id'      => $siswa_id,
                'kelas_id'      => $kelas_id,
                'pengaturan_id' => $pengaturanAktif->pengaturan_id,
                'status_akhir'  => 'proses',
            ]);
        }

        return redirect()->back()->with('success', count($request->siswa_ids) . ' siswa berhasil ditambahkan ke kelas.');
    }

    // 4. Keluarkan siswa dari kelas
    public function destroy($id)
    {
        $anggota = AnggotaKelas::with('siswa')->findOrFail($id);
        $namaSiswa = $anggota->siswa->nama_lengkap ?? 'Siswa';
        $anggota->delete();

        return redirect()->back()->with('success', $namaSiswa . ' berhasil dikeluarkan dari kelas.');
    }
    // 5. Tampilkan Halaman Form Kenaikan Kelas
    public function kenaikanKelas()
    {
        $pengaturans = Pengaturan::orderBy('tahun_ajaran', 'desc')->orderBy('semester', 'desc')->get();
        $kelas       = Kelas::orderBy('nama_kelas', 'asc')->get();
        
        return view('admin.anggota_kelas.kenaikan', compact('pengaturans', 'kelas'));
    }

    // 6. Ambil Data Siswa via AJAX berdasarkan Kelas & TA Sumber
    public function getSiswaKenaikan(Request $request)
    {
        $pengaturan_id = $request->pengaturan_id;
        $kelas_id      = $request->kelas_id;

        // Ambil siswa yang statusnya masih 'proses' (belum dinaikkan/diluluskan)
        $anggota = AnggotaKelas::with('siswa')
            ->where('pengaturan_id', $pengaturan_id)
            ->where('kelas_id', $kelas_id)
            ->where('status_akhir', 'proses')
            ->get();

        return response()->json($anggota);
    }

    // 7. Proses Mutasi / Kenaikan Kelas
    public function prosesKenaikan(Request $request)
    {
        $request->validate([
            'pengaturan_id_asal'   => 'required',
            'kelas_id_asal'        => 'required',
            'pengaturan_id_tujuan' => 'required|different:pengaturan_id_asal',
            'status_aksi'          => 'required|in:naik,tinggal,lulus',
            'siswa_ids'            => 'required|array',
        ], [
            'pengaturan_id_tujuan.different' => 'Tahun Pelajaran Tujuan harus berbeda dengan Tahun Pelajaran Asal!',
            'siswa_ids.required'             => 'Pilih minimal satu siswa untuk diproses.'
        ]);

        if ($request->status_aksi !== 'lulus' && empty($request->kelas_id_tujuan)) {
            return back()->with('error', 'Kelas tujuan wajib dipilih jika status Naik/Tinggal Kelas.');
        }

        DB::beginTransaction();
        try {
            foreach ($request->siswa_ids as $siswa_id) {
                // 1. Update Status Akhir di Kelas Asal (TA Lama)
                AnggotaKelas::where('siswa_id', $siswa_id)
                    ->where('pengaturan_id', $request->pengaturan_id_asal)
                    ->update(['status_akhir' => $request->status_aksi]);

                // 2. Jika bukan 'lulus', masukkan ke Kelas Baru (TA Baru)
                if ($request->status_aksi !== 'lulus') {
                    // Gunakan updateOrCreate untuk menghindari error duplikasi unique(siswa_id, pengaturan_id)
                    AnggotaKelas::updateOrCreate([
                        'siswa_id'      => $siswa_id,
                        'pengaturan_id' => $request->pengaturan_id_tujuan,
                    ], [
                        'kelas_id'     => $request->kelas_id_tujuan,
                        'status_akhir' => 'proses'
                    ]);
                } else {
                    // Jika 'lulus', ubah status Master Siswa menjadi 'lulus'
                    Siswa::where('id', $siswa_id)->update(['status_siswa' => 'lulus']);
                }
            }

            DB::commit();
            return redirect()->back()->with('success', count($request->siswa_ids) . ' siswa berhasil diproses (' . strtoupper($request->status_aksi) . ').');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }
    }
}