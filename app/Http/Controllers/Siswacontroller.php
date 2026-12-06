<?php

namespace App\Http\Controllers;

use Maatwebsite\Excel\Facades\Excel;
use App\Imports\SiswaImport;
use App\Exports\TemplateSiswaExport;
use App\Models\AnggotaKelas;
use App\Models\Siswa;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiswaController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('perPage', 10);
        $search  = $request->get('search');
        $status  = $request->get('status');

        // 1. Tangkap parameter Sorting (Default: nama_lengkap, Ascending)
        $sortBy  = $request->get('sort_by', 'nama_lengkap');
        $sortDir = $request->get('sort_dir', 'asc');

        // 2. Validasi kolom yang diizinkan untuk di-sort (Mencegah SQL Injection)
        $allowedSorts = ['nis', 'nama_lengkap', 'tanggal_masuk', 'pengaturan_id', 'status_siswa'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'nama_lengkap';
        }
        if (!in_array($sortDir, ['asc', 'desc'])) {
            $sortDir = 'asc';
        }
        // Hanya tampilkan siswa yang BUKAN lulus
        $query = Siswa::with('tahunMasuk')->where('status_siswa', '!=', 'lulus');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }
        // Filter Status Siswa
        if ($status && in_array($status, ['aktif', 'lulus', 'mutasi', 'keluar'])) {
            $query->where('status_siswa', $status);
        }

        // 3. Terapkan Sorting pada Query Database
        $query->orderBy($sortBy, $sortDir);

        $siswas = $query->paginate($perPage)->withQueryString();

        $tahunPelajarans = Pengaturan::select('pengaturan_id', 'tahun_ajaran', 'semester', 'is_active')
            ->orderBy('tahun_ajaran', 'desc')
            ->get()
            ->unique('tahun_ajaran');

        $statistik = [
            'total'   => Siswa::count(),
            'aktif'   => Siswa::where('status_siswa', 'aktif')->count(),
            'lulus'   => Siswa::where('status_siswa', 'lulus')->count(),
            'lainnya' => Siswa::whereIn('status_siswa', ['mutasi', 'keluar'])->count(),
        ];

        // 4. Kirim variabel sortBy dan sortDir ke View Blade
        return view('admin.siswa.index', compact(
            'siswas',
            'tahunPelajarans',
            'perPage',
            'search',
            'status',
            'statistik',
            'sortBy',
            'sortDir'
        ));

        $siswas = $query->orderBy('nis', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $tahunPelajarans = Pengaturan::select('pengaturan_id', 'tahun_ajaran', 'semester', 'is_active')
            ->orderBy('tahun_ajaran', 'desc')
            ->get()
            ->unique('tahun_ajaran');

        $statistik = [
            'total'   => Siswa::count(),
            'aktif'   => Siswa::where('status_siswa', 'aktif')->count(),
            'lulus'   => Siswa::where('status_siswa', 'lulus')->count(),
            'lainnya' => Siswa::whereIn('status_siswa', ['mutasi', 'keluar'])->count(),
        ];

        return view('admin.siswa.index', compact(
            'siswas',
            'tahunPelajarans',
            'perPage',
            'search',
            'status',
            'statistik'
        ));
    }

    // 2. TAMBAHKAN METHOD ALUMNI
    public function alumni(Request $request)
    {
        $perPage = $request->get('perPage', 10);
        $search  = $request->get('search');

        $sortBy  = $request->get('sort_by', 'nama_lengkap');
        $sortDir = $request->get('sort_dir', 'asc');

        $allowedSorts = ['nis', 'nama_lengkap', 'tanggal_masuk', 'pengaturan_id'];
        if (!in_array($sortBy, $allowedSorts)) $sortBy = 'nama_lengkap';
        if (!in_array($sortDir, ['asc', 'desc'])) $sortDir = 'asc';

        // Kunci query HANYA untuk status lulus
        // Eager load tambahan: riwayatLulus.pengaturan untuk mengambil TP Lulus
        $query = Siswa::with(['tahunMasuk', 'riwayatLulus.pengaturan'])->where('status_siswa', 'lulus');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nis', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        $query->orderBy($sortBy, $sortDir);
        $alumni = $query->paginate($perPage)->withQueryString();

        return view('admin.siswa.alumni', compact('alumni', 'perPage', 'search', 'sortBy', 'sortDir'));
    }

    public function store(Request $request)
    {
        $this->sanitizeInput($request);

        $validated = $request->validate([
            'nis'           => ['nullable', 'string', 'max:20', 'unique:siswas,nis'],
            'nisn'          => ['nullable', 'digits:10', 'unique:siswas,nisn'],
            'nama_lengkap'  => ['required', 'string', 'min:3', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'in:Islam,Protestan,Katolik,Hindu,Buddha,Konghucu'],
            'tanggal_masuk' => ['required', 'date'],
            'pengaturan_id' => ['required', 'exists:pengaturans,pengaturan_id'],
            'status_siswa'  => ['required', Rule::in(['aktif', 'lulus', 'mutasi', 'keluar'])],
        ], $this->pesanValidasi());

        // Jika form kosong, ubah jadi null di database agar tidak bentrok 'unique' string kosong
        $validated['nis']  = $validated['nis'] ?: null;
        $validated['nisn'] = $validated['nisn'] ?: null;

        Siswa::create($validated);

        return redirect()->route('siswa.index')
            ->with('success', 'Data siswa ' . $validated['nama_lengkap'] . ' berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $siswa = Siswa::findOrFail($id);

        $this->sanitizeInput($request);

        $validated = $request->validate([
            'nis'           => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('siswas', 'nis')->ignore($siswa->id)
            ],
            'nisn'          => [
                'nullable',
                'digits:10',
                Rule::unique('siswas', 'nisn')->ignore($siswa->id)
            ],
            'nama_lengkap'  => ['required', 'string', 'min:3', 'max:150'],
            'tanggal_masuk' => ['required', 'date'],
            'pengaturan_id' => ['required', 'exists:pengaturans,pengaturan_id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama' => ['nullable', 'in:Islam,Protestan,Katolik,Hindu,Buddha,Konghucu'],
            'status_siswa'  => ['required', Rule::in(['aktif', 'lulus', 'mutasi', 'keluar'])],
        ], $this->pesanValidasi());

        $validated['nis']  = $validated['nis'] ?: null;
        $validated['nisn'] = $validated['nisn'] ?: null;

        $siswa->update($validated);

        return redirect()->route('siswa.index')
            ->with('success', 'Data siswa ' . $siswa->nama_lengkap . ' berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $siswa = Siswa::findOrFail($id);
        $nama  = $siswa->nama_lengkap;
        $siswa->delete();

        return redirect()->route('siswa.index')
            ->with('success', 'Data siswa ' . $nama . ' berhasil dihapus!');
    }

    private function sanitizeInput(Request $request)
    {
        $input = $request->all();
        array_walk_recursive($input, function (&$value) {
            if (is_string($value)) {
                $value = trim(strip_tags($value));
            }
        });
        $request->merge($input);
    }

    private function pesanValidasi(): array
    {
        return [
            'nis.unique'             => 'NIS tersebut sudah terdaftar pada siswa lain.',
            'nisn.digits'            => 'NISN harus berjumlah tepat 10 digit angka jika diisi.',
            'nisn.unique'            => 'NISN tersebut sudah terdaftar pada siswa lain.',
            'nama_lengkap.required'  => 'Nama lengkap siswa wajib diisi.',
            'nama_lengkap.min'       => 'Nama lengkap minimal 3 karakter.',
            'tanggal_masuk.required' => 'Tanggal masuk wajib diisi.',
            'pengaturan_id.required' => 'Tahun pelajaran mulai masuk wajib dipilih.',
            'status_siswa.required'  => 'Status siswa wajib dipilih.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'jenis_kelamin.in'       => 'Pilihan jenis kelamin tidak valid.',
        ];
    }
    /**
     * Download Template Excel Siswa
     */
    public function downloadTemplate()
    {
        return Excel::download(new TemplateSiswaExport, 'Template_Import_Siswa.xlsx');
    }

    /**
     * Proses Import Excel Siswa
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'], // Max 5MB
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus berupa .xlsx, .xls, atau .csv.',
        ]);

        try {
            Excel::import(new SiswaImport, $request->file('file_excel'));
            return redirect()->route('siswa.index')
                ->with('success', 'Data Siswa berhasil diimpor & diperbarui (Upsert)!');
        } catch (\Exception $e) {
            return redirect()->route('siswa.index')
                ->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    /**
     * Menampilkan Detail Biodata dan Riwayat Kelas Siswa via AJAX
     */
    public function show($id)
    {
        $siswa = Siswa::with('tahunMasuk')->findOrFail($id);

        // Ambil riwayat penempatan kelas dari tabel anggota_kelas
        $riwayat = AnggotaKelas::with(['kelas.jurusan', 'pengaturan'])
            ->where('siswa_id', $id)
            ->join('pengaturans', 'anggota_kelas.pengaturan_id', '=', 'pengaturans.pengaturan_id')
            ->orderBy('pengaturans.tahun_ajaran', 'desc')
            ->orderBy('pengaturans.semester', 'desc')
            ->select('anggota_kelas.*') // Hindari bentrok kolom id dengan tabel join
            ->get();

        return response()->json([
            'success' => true,
            'siswa'   => $siswa,
            'riwayat' => $riwayat
        ]);
    }
}
