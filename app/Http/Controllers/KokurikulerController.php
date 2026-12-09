<?php

namespace App\Http\Controllers;

use App\Exports\TemplateKokurikulerExport;
use App\Imports\NilaiKokurikulerImport;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Kokurikuler;
use App\Models\NilaiKokurikuler;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class KokurikulerController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();
        $user            = Auth::user();
        $isGuru          = $user && $user->isGuru();
        $viewName        = $isGuru ? 'guru.kokurikuler.index' : 'admin.kokurikuler.index';

        if (!$pengaturanAktif) {
            return view($viewName, [
                'pengaturanAktif'  => null,
                'daftarKegiatan'   => collect(),
                'daftarKelas'      => collect(),
                'daftarGuru'       => collect(),
                'selectedKegiatan' => null,
                'selectedKelas'    => null,
                'daftarSiswa'      => collect(),
                'nilaiExisting'    => collect(),
            ]);
        }

        $kegiatanQuery = Kokurikuler::with('gurus')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->orderBy('id', 'asc');

        if ($isGuru) {
            $guruId = $this->resolveGuruId();
            $kegiatanQuery->where(function ($q) use ($guruId) {
                $q->where('guru_id', $guruId);
                if (Schema::hasTable('kokurikuler_guru')) {
                    $q->orWhereHas('gurus', fn($sub) => $sub->where('gurus.id', $guruId));
                }
            });
        }

        $daftarKegiatan = $kegiatanQuery->get();

        // Jika Guru hanya membina 1 kegiatan kokurikuler, pilih otomatis
        $kokurikulerId = $request->get('kokurikuler_id');
        if (!$kokurikulerId && $isGuru && $daftarKegiatan->count() === 1) {
            $kokurikulerId = $daftarKegiatan->first()->id;
        }

        $kelasQuery = Kelas::with('jurusan')
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc');

        // Batasi daftar kelas untuk Guru sesuai tingkat tema kokurikuler yang dibinanya
        if ($isGuru) {
            $tingkatBinaan = $daftarKegiatan->pluck('tingkat')->filter()->unique()->values();
            if ($tingkatBinaan->isNotEmpty()) {
                $kelasQuery->whereIn('angkatan', $tingkatBinaan);
            }
        }

        $daftarKelas = $kelasQuery->get();
        $daftarGuru  = $isGuru ? collect() : Guru::orderBy('nama_lengkap', 'asc')->get();

        $kelasId          = $request->get('kelas_id');
        $selectedKegiatan = null;
        $selectedKelas    = null;
        $daftarSiswa      = collect();
        $nilaiExisting    = collect();

        if ($kokurikulerId) {
            $selectedKegiatan = Kokurikuler::with('gurus')
                ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                ->find($kokurikulerId);

            if ($selectedKegiatan) {
                $this->authorizeGuruKegiatan($selectedKegiatan);

                if ($kelasId) {
                    $candidateKelas = Kelas::with('jurusan')->find($kelasId);

                    $tingkatCocok = empty($selectedKegiatan->tingkat)
                        || ($candidateKelas && strcasecmp((string) $candidateKelas->angkatan, (string) $selectedKegiatan->tingkat) === 0);

                    if ($candidateKelas && $tingkatCocok) {
                        $selectedKelas = $candidateKelas;

                        $daftarSiswa = AnggotaKelas::with('siswa')
                            ->where('kelas_id', $selectedKelas->kelas_id)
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

                        $nilaiExisting = NilaiKokurikuler::where('kokurikuler_id', $selectedKegiatan->id)
                            ->where('kelas_id', $selectedKelas->kelas_id)
                            ->pluck('deskripsi', 'siswa_id');
                    }
                }
            }
        }

        return view($viewName, compact(
            'pengaturanAktif',
            'daftarKegiatan',
            'daftarKelas',
            'daftarGuru',
            'selectedKegiatan',
            'selectedKelas',
            'daftarSiswa',
            'nilaiExisting'
        ));
    }

    // Tambah Master Kegiatan / Tema Kokurikuler (Khusus Admin)
    public function storeKegiatan(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'kode_kegiatan' => ['nullable', 'string', 'max:50'],
            'nama_kegiatan' => ['required', 'string', 'max:200'],
            'tingkat'       => ['required', Rule::in(['X', 'XI', 'XII'])],
            'guru_ids'      => ['required', 'array', 'min:1'],
            'guru_ids.*'    => ['required', 'exists:gurus,id'],
        ], [
            'nama_kegiatan.required' => 'Nama Kegiatan / Tema wajib diisi.',
            'tingkat.required'       => 'Tingkat kelas wajib dipilih.',
            'tingkat.in'             => 'Tingkat harus X, XI, atau XII.',
            'guru_ids.required'      => 'Minimal pilih satu guru pengampu kokurikuler.',
            'guru_ids.min'           => 'Minimal pilih satu guru pengampu kokurikuler.',
            'guru_ids.*.exists'      => 'Salah satu guru pengampu tidak ditemukan.',
        ]);

        $guruIds = array_values(array_unique($validated['guru_ids']));
        $jumlah  = Kokurikuler::where('pengaturan_id', $pengaturanAktif->pengaturan_id)->count();

        $kegiatan = DB::transaction(function () use ($pengaturanAktif, $validated, $guruIds, $jumlah) {
            $keg = Kokurikuler::create([
                'pengaturan_id' => $pengaturanAktif->pengaturan_id,
                'kode_kegiatan' => !empty($validated['kode_kegiatan'])
                    ? trim(strip_tags($validated['kode_kegiatan']))
                    : 'KOKURIKULER ' . ($jumlah + 1),
                'nama_kegiatan' => trim(strip_tags($validated['nama_kegiatan'])),
                'tingkat'       => $validated['tingkat'],
                'guru_id'       => $guruIds[0] ?? null,
            ]);

            $keg->gurus()->sync($guruIds);

            return $keg;
        });

        return redirect()->route('kokurikuler.index', ['kokurikuler_id' => $kegiatan->id])
            ->with('success', 'Kegiatan / Tema Kokurikuler berhasil ditambahkan!');
    }

    // Perbarui Master Kegiatan / Tema Kokurikuler (Khusus Admin)
    public function updateKegiatan(Request $request, $id)
    {
        $kegiatan = Kokurikuler::findOrFail($id);

        $validated = $request->validate([
            'kode_kegiatan' => ['required', 'string', 'max:50'],
            'nama_kegiatan' => ['required', 'string', 'max:200'],
            'tingkat'       => ['required', Rule::in(['X', 'XI', 'XII'])],
            'guru_ids'      => ['required', 'array', 'min:1'],
            'guru_ids.*'    => ['required', 'exists:gurus,id'],
        ], [
            'kode_kegiatan.required' => 'Label / Kode kegiatan wajib diisi.',
            'nama_kegiatan.required' => 'Nama Kegiatan / Tema wajib diisi.',
            'tingkat.required'       => 'Tingkat kelas wajib dipilih.',
            'guru_ids.required'      => 'Minimal pilih satu guru pengampu kokurikuler.',
            'guru_ids.min'           => 'Minimal pilih satu guru pengampu kokurikuler.',
        ]);

        $guruIds = array_values(array_unique($validated['guru_ids']));

        DB::transaction(function () use ($kegiatan, $validated, $guruIds) {
            $kegiatan->update([
                'kode_kegiatan' => trim(strip_tags($validated['kode_kegiatan'])),
                'nama_kegiatan' => trim(strip_tags($validated['nama_kegiatan'])),
                'tingkat'       => $validated['tingkat'],
                'guru_id'       => $guruIds[0] ?? null,
            ]);

            $kegiatan->gurus()->sync($guruIds);
        });

        return redirect()->route('kokurikuler.index', ['kokurikuler_id' => $kegiatan->id])
            ->with('success', 'Kegiatan / Tema Kokurikuler berhasil diperbarui!');
    }

    // Hapus Master Kegiatan / Tema Kokurikuler (Khusus Admin)
    public function destroyKegiatan($id)
    {
        $kegiatan = Kokurikuler::findOrFail($id);

        DB::transaction(function () use ($kegiatan) {
            $kegiatan->gurus()->detach();
            $kegiatan->nilaiKokurikulers()->delete();
            $kegiatan->delete();
        });

        return redirect()->route('kokurikuler.index')
            ->with('success', 'Kegiatan / Tema Kokurikuler berhasil dihapus.');
    }

    // Simpan Deskripsi Nilai Kokurikuler Siswa (Massal)
    public function storeNilai(Request $request)
    {
        $request->validate([
            'kokurikuler_id' => ['required', 'exists:kokurikulers,id'],
            'kelas_id'       => ['required', 'exists:kelas,kelas_id'],
            'deskripsi'      => ['nullable', 'array'],
        ]);

        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();
        $kegiatan        = Kokurikuler::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->findOrFail($request->kokurikuler_id);
        $kelas           = Kelas::findOrFail($request->kelas_id);

        $this->authorizeGuruKegiatan($kegiatan);

        if (!empty($kegiatan->tingkat) && strcasecmp((string) $kelas->angkatan, (string) $kegiatan->tingkat) !== 0) {
            return redirect()->back()->with(
                'error',
                "Kelas {$kelas->nama_kelas} (Tingkat {$kelas->angkatan}) tidak sesuai dengan tingkat kegiatan (Tingkat {$kegiatan->tingkat})."
            );
        }

        $deskripsiList = $request->input('deskripsi', []);

        DB::beginTransaction();
        try {
            $terisi = 0;
            foreach ($deskripsiList as $siswaId => $teks) {
                $clean = trim(strip_tags((string) $teks));

                if ($clean !== '') {
                    NilaiKokurikuler::updateOrCreate(
                        [
                            'pengaturan_id'  => $pengaturanAktif->pengaturan_id,
                            'kokurikuler_id' => $kegiatan->id,
                            'kelas_id'       => $kelas->kelas_id,
                            'siswa_id'       => $siswaId,
                        ],
                        [
                            'deskripsi' => $clean,
                        ]
                    );
                    $terisi++;
                } else {
                    NilaiKokurikuler::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                        ->where('kokurikuler_id', $kegiatan->id)
                        ->where('kelas_id', $kelas->kelas_id)
                        ->where('siswa_id', $siswaId)
                        ->delete();
                }
            }

            DB::commit();
            return $this->redirectKokurikuler([
                'kokurikuler_id' => $kegiatan->id,
                'kelas_id'       => $kelas->kelas_id,
            ])->with('success', "Deskripsi kokurikuler untuk {$terisi} siswa berhasil disimpan!");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan nilai kokurikuler: ' . $e->getMessage());
        }
    }

    // Export / Download Template Excel
    public function downloadTemplate(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kokurikuler_id' => ['required', 'exists:kokurikulers,id'],
            'kelas_id'       => ['required', 'exists:kelas,kelas_id'],
        ]);

        $kegiatan = Kokurikuler::findOrFail($request->kokurikuler_id);
        $kelas    = Kelas::findOrFail($request->kelas_id);

        $this->authorizeGuruKegiatan($kegiatan);

        if (!empty($kegiatan->tingkat) && strcasecmp((string) $kelas->angkatan, (string) $kegiatan->tingkat) !== 0) {
            abort(403, 'Kelas tidak sesuai dengan tingkat kegiatan kokurikuler.');
        }

        $namaFile = 'Kokurikuler_' . Str::slug($kelas->nama_kelas) . '_' . Str::slug($kegiatan->nama_kegiatan) . '.xlsx';

        return Excel::download(
            new TemplateKokurikulerExport(
                $pengaturanAktif->pengaturan_id,
                $kegiatan->id,
                $kelas->kelas_id
            ),
            $namaFile
        );
    }

    // Import Excel Nilai Kokurikuler
    public function importExcel(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kokurikuler_id' => ['required', 'exists:kokurikulers,id'],
            'kelas_id'       => ['required', 'exists:kelas,kelas_id'],
            'file_excel'     => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus .xlsx, .xls, atau .csv.',
        ]);

        $kegiatan = Kokurikuler::findOrFail($request->kokurikuler_id);
        $kelas    = Kelas::findOrFail($request->kelas_id);

        $this->authorizeGuruKegiatan($kegiatan);

        if (!empty($kegiatan->tingkat) && strcasecmp((string) $kelas->angkatan, (string) $kegiatan->tingkat) !== 0) {
            return redirect()->back()->with('error', 'Kelas yang dipilih tidak sesuai dengan tingkat kegiatan kokurikuler.');
        }

        try {
            Excel::import(
                new NilaiKokurikulerImport(
                    $pengaturanAktif->pengaturan_id,
                    (int) $kegiatan->id,
                    (int) $kelas->kelas_id
                ),
                $request->file('file_excel')
            );

            return $this->redirectKokurikuler([
                'kokurikuler_id' => $kegiatan->id,
                'kelas_id'       => $kelas->kelas_id,
            ])->with('success', 'Deskripsi Nilai Kokurikuler berhasil diimpor dari Excel!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    private function authorizeGuruKegiatan(Kokurikuler $kegiatan): void
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            return;
        }

        $guruId     = $this->resolveGuruId();
        $cocokUtama = $guruId > 0 && (int) $kegiatan->guru_id === $guruId;
        $cocokPivot = $guruId > 0
            && Schema::hasTable('kokurikuler_guru')
            && $kegiatan->gurus()->where('gurus.id', $guruId)->exists();

        if (!$cocokUtama && !$cocokPivot) {
            abort(403, 'Anda tidak terdaftar sebagai guru pembina kegiatan kokurikuler ini.');
        }
    }

    private function resolveGuruId(): int
    {
        $user = Auth::user();
        if (!$user) {
            return 0;
        }

        if (!empty($user->guru_id)) {
            return (int) $user->guru_id;
        }

        if ($user->isGuru() && !empty($user->email)) {
            return (int) (Guru::where('email', $user->email)->value('id') ?? 0);
        }

        return 0;
    }

    private function redirectKokurikuler(array $params = [])
    {
        $user      = Auth::user();
        $routeName = ($user && $user->isGuru() && Route::has('guru.kokurikuler.index'))
            ? 'guru.kokurikuler.index'
            : 'kokurikuler.index';

        return redirect()->route($routeName, $params);
    }
}