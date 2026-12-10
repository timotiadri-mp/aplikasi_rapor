<?php

namespace App\Http\Controllers;

use App\Exports\TemplateKehadiranExport;
use App\Imports\KehadiranCatatanImport;
use App\Models\AnggotaKelas;
use App\Models\KehadiranCatatan;
use App\Models\Kelas;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class KehadiranCatatanController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.kehadiran_catatan.index', [
                'pengaturanAktif' => null,
                'daftarKelas'     => collect(),
                'selectedKelas'   => null,
                'daftarSiswa'     => collect(),
                'dataExisting'    => collect(),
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

        $selectedKelas = null;
        $daftarSiswa   = collect();
        $dataExisting  = collect();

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

                $dataExisting = KehadiranCatatan::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where('kelas_id', $selectedKelas->kelas_id)
                    ->get()
                    ->keyBy('siswa_id');
            }
        }

        return view('admin.kehadiran_catatan.index', compact(
            'pengaturanAktif',
            'daftarKelas',
            'selectedKelas',
            'daftarSiswa',
            'dataExisting'
        ));
    }

    public function downloadTemplate(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mengunduh template untuk kelas perwalian Anda.');
        }

        $kelas    = Kelas::findOrFail($request->kelas_id);
        $namaFile = 'Kehadiran_Catatan_' . Str::slug($kelas->nama_kelas) . '.xlsx';

        return Excel::download(
            new TemplateKehadiranExport($pengaturanAktif->pengaturan_id, $kelas->kelas_id),
            $namaFile
        );
    }

    public function importExcel(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id'   => ['required', 'exists:kelas,kelas_id'],
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat mengimpor data untuk kelas perwalian Anda.');
        }

        try {
            Excel::import(
                new KehadiranCatatanImport($pengaturanAktif->pengaturan_id, (int) $request->kelas_id),
                $request->file('file_excel')
            );

            $redirectUrl = $waliKelas
                ? route('guru.wali-kelas.kehadiran.index')
                : route('kehadiran-catatan.index', ['kelas_id' => $request->kelas_id]);

            return redirect($redirectUrl)
                ->with('success', 'Data kehadiran & catatan wali kelas berhasil diimpor dari Excel!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id'                  => ['required', 'exists:kelas,kelas_id'],
            'data'                      => ['nullable', 'array'],
            'data.*.sakit'              => ['nullable', 'integer', 'min:0', 'max:365'],
            'data.*.izin'               => ['nullable', 'integer', 'min:0', 'max:365'],
            'data.*.tanpa_keterangan'   => ['nullable', 'integer', 'min:0', 'max:365'],
            'data.*.catatan_wali_kelas' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($waliKelas && (int) $request->kelas_id !== (int) $waliKelas->kelas_id) {
            abort(403, 'Anda hanya dapat menyimpan data untuk kelas perwalian Anda.');
        }

        $siswaValidIds = AnggotaKelas::with('siswa')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('kelas_id', $request->kelas_id)
            ->get()
            ->filter(fn($ak) => !$this->isSiswaKeluar($ak))
            ->pluck('siswa_id')
            ->toArray();

        $inputData = $request->input('data', []);

        DB::beginTransaction();
        try {
            $tersimpan = 0;

            foreach ($inputData as $siswaId => $row) {
                if (!in_array((int) $siswaId, $siswaValidIds, true)) {
                    continue;
                }

                $sakit   = isset($row['sakit']) && $row['sakit'] !== '' ? (int) $row['sakit'] : 0;
                $izin    = isset($row['izin']) && $row['izin'] !== '' ? (int) $row['izin'] : 0;
                $alpha   = isset($row['tanpa_keterangan']) && $row['tanpa_keterangan'] !== '' ? (int) $row['tanpa_keterangan'] : 0;
                $catatan = isset($row['catatan_wali_kelas']) ? trim(strip_tags((string) $row['catatan_wali_kelas'])) : null;

                KehadiranCatatan::updateOrCreate(
                    [
                        'pengaturan_id' => $pengaturanAktif->pengaturan_id,
                        'kelas_id'      => $request->kelas_id,
                        'siswa_id'      => $siswaId,
                    ],
                    [
                        'sakit'              => max(0, $sakit),
                        'izin'               => max(0, $izin),
                        'tanpa_keterangan'   => max(0, $alpha),
                        'catatan_wali_kelas' => $catatan !== '' ? $catatan : null,
                    ]
                );
                $tersimpan++;
            }

            DB::commit();

            $redirectUrl = $waliKelas
                ? route('guru.wali-kelas.kehadiran.index')
                : route('kehadiran-catatan.index', ['kelas_id' => $request->kelas_id]);

            return redirect($redirectUrl)
                ->with('success', "Data kehadiran & catatan wali kelas untuk {$tersimpan} siswa berhasil disimpan!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        $punyaAksesKehadiran = $user
            && method_exists($user, 'punyaAksesModul')
            && ($user->punyaAksesModul('kehadiran_catatan') || $user->punyaAksesModul('prestasi_kehadiran'));

        if ($user && $user->isGuru() && !$punyaAksesKehadiran) {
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