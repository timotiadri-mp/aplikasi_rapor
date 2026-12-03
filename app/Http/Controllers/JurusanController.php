<?php

namespace App\Http\Controllers;

use App\Models\Jurusan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JurusanController extends Controller
{
    /**
     * Menampilkan daftar Jurusan beserta jumlah kelas di dalamnya
     */
    public function index()
    {
        $jurusans = Jurusan::withCount('kelas')->latest()->get();

        return view('admin.jurusan.index', compact('jurusans'));
    }

    /**
     * Menyimpan data Jurusan baru
     */
    public function store(Request $request)
    {
        // 1. Sanitasi Input (Anti-XSS)
        $this->sanitizeInput($request);

        // 2. Validasi Input Ketat
        $validated = $request->validate([
            'bidang_keahlian'      => ['required', 'string', 'min:3', 'max:100'],
            'program_keahlian'     => ['required', 'string', 'min:3', 'max:100'],
            'konsentrasi_keahlian' => ['required', 'string', 'min:3', 'max:100', 'unique:jurusans,konsentrasi_keahlian'],
        ], $this->pesanValidasi());

        Jurusan::create($validated);

        return redirect()->route('jurusan.index')
            ->with('success', 'Konsentrasi Keahlian ' . $validated['konsentrasi_keahlian'] . ' berhasil ditambahkan!');
    }

    /**
     * Memperbarui data Jurusan
     */
    public function update(Request $request, $id)
    {
        $jurusan = Jurusan::findOrFail($id);

        // 1. Sanitasi Input (Anti-XSS)
        $this->sanitizeInput($request);

        // 2. Validasi Input (Abaikan unique untuk ID jurusan yang sedang diedit)
        $validated = $request->validate([
            'bidang_keahlian'      => ['required', 'string', 'min:3', 'max:100'],
            'program_keahlian'     => ['required', 'string', 'min:3', 'max:100'],
            'konsentrasi_keahlian' => [
                'required',
                'string',
                'min:3',
                'max:100',
                Rule::unique('jurusans', 'konsentrasi_keahlian')->ignore($jurusan->jurusan_id, 'jurusan_id')
            ],
        ], $this->pesanValidasi());

        $jurusan->update($validated);

        return redirect()->route('jurusan.index')
            ->with('success', 'Data Jurusan ' . $jurusan->konsentrasi_keahlian . ' berhasil diperbarui!');
    }

    /**
     * Menghapus data Jurusan (Dilengkapi Proteksi Relasi 1:N ke Tabel Kelas)
     */
    public function destroy($id)
    {
        $jurusan = Jurusan::withCount('kelas')->findOrFail($id);

        // Proteksi: Tolak penghapusan jika jurusan masih memiliki kelas aktif
        if ($jurusan->kelas_count > 0) {
            return redirect()->route('jurusan.index')
                ->with('error', 'Gagal menghapus! Jurusan "' . $jurusan->konsentrasi_keahlian . '" masih memiliki ' . $jurusan->kelas_count . ' kelas aktif.');
        }

        $nama = $jurusan->konsentrasi_keahlian;
        $jurusan->delete();

        return redirect()->route('jurusan.index')
            ->with('success', 'Jurusan ' . $nama . ' berhasil dihapus!');
    }

    /**
     * Fungsi Private: Membersihkan tag HTML berbahaya & spasi berlebih
     */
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

    /**
     * Pesan Validasi Kustom Bahasa Indonesia
     */
    private function pesanValidasi(): array
    {
        return [
            'bidang_keahlian.required'      => 'Bidang Keahlian wajib diisi.',
            'bidang_keahlian.min'           => 'Bidang Keahlian minimal 3 karakter.',
            'program_keahlian.required'     => 'Program Keahlian wajib diisi.',
            'program_keahlian.min'          => 'Program Keahlian minimal 3 karakter.',
            'konsentrasi_keahlian.required' => 'Konsentrasi Keahlian wajib diisi.',
            'konsentrasi_keahlian.min'      => 'Konsentrasi Keahlian minimal 3 karakter.',
            'konsentrasi_keahlian.unique'   => 'Konsentrasi Keahlian tersebut sudah terdaftar.',
        ];
    }
}