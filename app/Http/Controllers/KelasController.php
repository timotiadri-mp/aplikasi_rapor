<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Jurusan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelasController extends Controller
{
    /**
     * Menampilkan daftar Kelas beserta relasi Jurusannya
     */
    public function index(Request $request)
    {
        $perPage    = $request->get('perPage', 10);
        $search     = $request->get('search');
        $angkatan   = $request->get('angkatan');
        $jurusan_id = $request->get('jurusan_id');

        $query = Kelas::with('jurusan');

        // 1. Pencarian berdasarkan Nama Kelas atau Nama Jurusan
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_kelas', 'like', "%{$search}%")
                    ->orWhereHas('jurusan', function ($jq) use ($search) {
                        $jq->where('konsentrasi_keahlian', 'like', "%{$search}%")
                            ->orWhere('program_keahlian', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filter Angkatan (X, XI, XII)
        if ($angkatan && in_array($angkatan, ['X', 'XI', 'XII'])) {
            $query->where('angkatan', $angkatan);
        }

        // 3. Filter Jurusan
        if ($jurusan_id) {
            $query->where('jurusan_id', $jurusan_id);
        }

        $kelas = $query->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $jurusans = Jurusan::orderBy('konsentrasi_keahlian', 'asc')->get();
        // Hitung jumlah kelas per tingkat untuk Chart & Ringkasan
        $statistikAngkatan = [
            'X'     => Kelas::where('angkatan', 'X')->count(),
            'XI'    => Kelas::where('angkatan', 'XI')->count(),
            'XII'   => Kelas::where('angkatan', 'XII')->count(),
            'total' => Kelas::count(),
        ];

        return view('admin.kelas.index', compact(
            'kelas',
            'jurusans',
            'perPage',
            'search',
            'angkatan',
            'jurusan_id',
            'statistikAngkatan'
        ));
    }
    /**
     * Menyimpan data Kelas baru
     */
    public function store(Request $request)
    {
        // 1. Sanitasi Input (Anti-XSS & Format Huruf Kapital Rapi)
        $this->sanitizeInput($request);

        // 2. Validasi Input Ketat
        $validated = $request->validate([
            'nama_kelas' => ['required', 'string', 'min:2', 'max:50', 'unique:kelas,nama_kelas'],
            'jurusan_id' => ['required', 'exists:jurusans,jurusan_id'],
            'angkatan'   => ['required', Rule::in(['X', 'XI', 'XII'])],
        ], $this->pesanValidasi());

        Kelas::create($validated);

        return redirect()->route('kelas.index')
            ->with('success', 'Rombongan Belajar (Kelas) ' . $validated['nama_kelas'] . ' berhasil ditambahkan!');
    }

    /**
     * Memperbarui data Kelas
     */
    public function update(Request $request, $id)
    {
        $kelas = Kelas::findOrFail($id);

        // 1. Sanitasi Input
        $this->sanitizeInput($request);

        // 2. Validasi Input (Abaikan unique untuk ID kelas yang sedang diedit)
        $validated = $request->validate([
            'nama_kelas' => [
                'required',
                'string',
                'min:2',
                'max:50',
                Rule::unique('kelas', 'nama_kelas')->ignore($kelas->kelas_id, 'kelas_id')
            ],
            'jurusan_id' => ['required', 'exists:jurusans,jurusan_id'],
            'angkatan'   => ['required', Rule::in(['X', 'XI', 'XII'])],
        ], $this->pesanValidasi());

        $kelas->update($validated);

        return redirect()->route('kelas.index')
            ->with('success', 'Data Kelas ' . $kelas->nama_kelas . ' berhasil diperbarui!');
    }

    /**
     * Menghapus data Kelas
     */
    public function destroy($id)
    {
        $kelas = Kelas::findOrFail($id);
        $nama = $kelas->nama_kelas;
        $kelas->delete();

        return redirect()->route('kelas.index')
            ->with('success', 'Data Kelas ' . $nama . ' berhasil dihapus!');
    }

    /**
     * Fungsi Private: Membersihkan tag HTML berbahaya & merapikan spasi
     */
    private function sanitizeInput(Request $request)
    {
        $input = $request->all();
        array_walk_recursive($input, function (&$value) {
            if (is_string($value)) {
                $value = trim(strip_tags($value));
            }
        });

        // Otomatis ubah nama_kelas menjadi huruf kapital (Contoh: "x pplg 1" -> "X PPLG 1")
        if (isset($input['nama_kelas'])) {
            $input['nama_kelas'] = strtoupper($input['nama_kelas']);
        }

        $request->merge($input);
    }

    /**
     * Pesan Validasi Kustom Bahasa Indonesia
     */
    private function pesanValidasi(): array
    {
        return [
            'nama_kelas.required' => 'Nama Kelas / Rombel wajib diisi.',
            'nama_kelas.min'      => 'Nama Kelas minimal 2 karakter.',
            'nama_kelas.max'      => 'Nama Kelas maksimal 50 karakter.',
            'nama_kelas.unique'   => 'Nama Kelas ini sudah terdaftar di dalam sistem.',
            'jurusan_id.required' => 'Konsentrasi Keahlian (Jurusan) wajib dipilih.',
            'jurusan_id.exists'   => 'Jurusan yang dipilih tidak valid atau tidak ditemukan.',
            'angkatan.required' => 'Angkatan/tingkat kelas wajib dipilih.',
            'angkatan.in'       => 'Pilihan angkatan harus X, XI, atau XII.',
        ];
    }
}
