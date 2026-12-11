<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\Pengaturan;
use App\Models\AnggotaKelas;
use App\Models\WaliKelas;
use App\Exports\AnggotaKelasExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;

class AnggotaKelasController extends Controller
{
    // 1. Tampilkan daftar kelas untuk dipilih (berdasarkan Pengaturan Aktif)
    public function index()
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        if (!$pengaturanAktif) {
            return redirect()->route('dashboard')->with('error', 'Silakan aktifkan Tahun Pelajaran terlebih dahulu!');
        }

        $hasStatusSiswa = Schema::hasColumn('siswas', 'status');
        // Ambil kelas beserta jumlah anggota di tahun ajaran aktif
        $kelas = Kelas::with('jurusan')
            ->withCount(['anggota as anggota_count' => function ($query) use ($pengaturanAktif, $hasStatusSiswa) {
                $query->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where(function ($q) {
                        $q->whereNull('status_akhir')
                            ->orWhereRaw('LOWER(TRIM(status_akhir)) != ?', ['keluar']);
                    })
                    ->whereHas('siswa', function ($qs) use ($hasStatusSiswa) {
                        if ($hasStatusSiswa) {
                            $qs->whereNull('status_siswa')
                                ->orWhereRaw('LOWER(TRIM(status_siswa)) != ?', ['keluar']);
                        }
                    });
            }])
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get();

        return view('admin.anggota_kelas.index', compact('kelas', 'pengaturanAktif'));
    }

    // 2. Kelola anggota di dalam kelas spesifik
    public function manage(Request $request, $kelas_id)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        $kelas = Kelas::with('jurusan')->findOrFail($kelas_id);

        // Siswa yang SUDAH ada di kelas ini pada TA Aktif (kecuali yang berstatus keluar)
        $anggotaTerdaftar = AnggotaKelas::with('siswa')
            ->where('kelas_id', $kelas_id)
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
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

        // Filter pencarian nama/NIS/NISN, jenis kelamin, dan agama (jika dikirim melalui query GET)
        if ($request->filled('search')) {
            $keyword = mb_strtolower(trim((string) $request->search));
            $anggotaTerdaftar = $anggotaTerdaftar->filter(function ($ak) use ($keyword) {
                $nama = mb_strtolower((string) ($ak->siswa->nama_lengkap ?? ''));
                $nis  = mb_strtolower((string) ($ak->siswa->nis ?? ''));
                $nisn = mb_strtolower((string) ($ak->siswa->nisn ?? ''));

                return str_contains($nama, $keyword)
                    || str_contains($nis, $keyword)
                    || str_contains($nisn, $keyword);
            })->values();
        }

        if ($request->filled('jenis_kelamin')) {
            $jkFilter = strtoupper(trim((string) $request->jenis_kelamin));
            $anggotaTerdaftar = $anggotaTerdaftar->filter(function ($ak) use ($jkFilter) {
                return strtoupper(trim((string) ($ak->siswa->jenis_kelamin ?? ''))) === $jkFilter;
            })->values();
        }

        if ($request->filled('agama')) {
            $agamaFilter = strtolower(trim((string) $request->agama));
            $anggotaTerdaftar = $anggotaTerdaftar->filter(function ($ak) use ($agamaFilter) {
                $agamaSiswa = strtolower(trim((string) ($ak->siswa->agama ?? '')));
                if (in_array($agamaFilter, ['kristen', 'protestan'], true)) {
                    return in_array($agamaSiswa, ['kristen', 'protestan'], true);
                }

                return $agamaSiswa === $agamaFilter;
            })->values();
        }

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
    //8. Update Data Siswa dari Halaman Anggota Kelas
    public function updateSiswa(Request $request, $id)
    {
        $siswa = Siswa::findOrFail($id);

        $validated = $request->validate([
            'nis'           => ['required', 'string', 'max:30', 'unique:siswas,nis,' . $siswa->id],
            'nisn'          => ['nullable', 'string', 'max:20', 'unique:siswas,nisn,' . $siswa->id],
            'nama_lengkap'  => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'agama'         => ['nullable', 'in:Islam,Protestan,Katolik,Hindu,Buddha,Konghucu'],
            'tempat_lahir'  => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'alamat'        => ['nullable', 'string', 'max:500'],
            'no_hp'         => ['nullable', 'string', 'max:25'],
            'nama_ayah'     => ['nullable', 'string', 'max:150'],
            'nama_ibu'      => ['nullable', 'string', 'max:150'],
        ], [
            'nis.required'           => 'NIS wajib diisi.',
            'nis.unique'             => 'NIS sudah digunakan siswa lain.',
            'nisn.unique'            => 'NISN sudah digunakan siswa lain.',
            'nama_lengkap.required'  => 'Nama lengkap siswa wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'agama.in'               => 'Pilihan agama tidak valid.',
        ]);

        $kolomTabel = Schema::getColumnListing('siswas');
        $dataUpdate = array_intersect_key($validated, array_flip($kolomTabel));

        $siswa->update($dataUpdate);

        return back()->with('success', 'Data siswa ' . $siswa->nama_lengkap . ' berhasil diperbarui.');
    }
    // 9. Export Data Anggota Kelas ke Excel
    public function exportExcel($kelas_id)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();
        $kelas           = Kelas::with('jurusan')->where('kelas_id', $kelas_id)->firstOrFail();

        $anggotaTerdaftar = AnggotaKelas::with('siswa')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('kelas_id', $kelas->kelas_id)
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

        $waliKelasNama = WaliKelas::with('guru')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('kelas_id', $kelas->kelas_id)
            ->first()?->guru?->nama_lengkap ?? '-';

        $namaFile = 'Anggota_Kelas_' . Str::slug($kelas->nama_kelas) . '_' . Str::slug($pengaturanAktif->tahun_ajaran) . '.xlsx';

        return Excel::download(
            new AnggotaKelasExport($kelas, $pengaturanAktif, $anggotaTerdaftar, $waliKelasNama),
            $namaFile
        );
    }
}
