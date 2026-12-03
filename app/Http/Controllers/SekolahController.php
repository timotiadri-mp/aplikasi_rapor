<?php

namespace App\Http\Controllers;

use App\Models\Sekolah;
use App\Models\KepalaSekolah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SekolahController extends Controller
{
    /**
     * Menampilkan daftar sekolah & data kepala sekolah untuk dropdown
     */
    public function index()
    {
        $sekolahs = Sekolah::with('kepalaSekolah')->latest()->get();

        // Ambil daftar kepala sekolah beserta status apakah sudah menjabat di sekolah lain
        $kepalaSekolahs = KepalaSekolah::with('sekolah')->orderBy('nama', 'asc')->get();

        return view('admin.sekolah.index', compact('sekolahs', 'kepalaSekolahs'));
    }

    /**
     * Menyimpan data sekolah baru dengan sanitasi & validasi ketat
     */
    public function store(Request $request)
    {
        // 1. Sanitasi Input (Cegah XSS & bersihkan spasi)
        $this->sanitizeInput($request);

        // 2. Validasi Input Ketat
        $validated = $request->validate([
            'nama_sekolah'     => ['required', 'string', 'min:5', 'max:100'],
            'npsn'             => ['required', 'digits:8', 'unique:sekolahs,npsn'],
            'alamat'           => ['required', 'string', 'max:500'],
            'kode_pos'         => ['required', 'digits:5'],
            'telepon'          => ['nullable', 'regex:/^[0-9+\-\s()]+$/', 'max:20'],
            'kelurahan'        => ['required', 'string', 'max:100'],
            'kecamatan'        => ['required', 'string', 'max:100'],
            'kabupaten_kota'   => ['required', 'string', 'max:100'],
            'provinsi'         => ['required', 'string', 'max:100'],
            'website'          => ['nullable', 'url', 'max:100'],
            'email'            => ['nullable', 'email:rfc,dns', 'max:100'],
            'kurikulum'        => ['required', 'string', 'max:50'],
            'akreditasi'       => ['required', Rule::in(['A', 'B', 'C', 'TT'])],
            // Validasi Relasi 1:1 (kepalasekolah_id wajib unik di tabel sekolahs)
            'logo'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // Validasi logo max 2MB
            'kepalasekolah_id' => ['required', 'exists:kepala_sekolahs,kepalasekolah_id', 'unique:sekolahs,kepalasekolah_id'],
        ], $this->pesanValidasi());

        // Proses Upload Logo Sekolah
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $namaFile = 'logo-' . \Illuminate\Support\Str::slug($request->nama_sekolah) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $validated['logo'] = $file->storeAs('sekolah_logo', $namaFile, 'public');
        }
        Sekolah::create($validated);

        return redirect()->route('sekolah.index')
            ->with('success', 'Identitas Sekolah berhasil disimpan!');
    }

    /**
     * Memperbarui data sekolah
     */
    public function update(Request $request, $id)
    {
        $sekolah = Sekolah::findOrFail($id);

        // 1. Sanitasi Input
        $this->sanitizeInput($request);

        // 2. Validasi Input (Abaikan unique untuk ID sekolah yang sedang diedit)
        $validated = $request->validate([
            'nama_sekolah'     => ['required', 'string', 'min:5', 'max:100'],
            'npsn'             => ['required', 'digits:8', Rule::unique('sekolahs', 'npsn')->ignore($sekolah->sekolah_id, 'sekolah_id')],
            'alamat'           => ['required', 'string', 'max:500'],
            'kode_pos'         => ['required', 'digits:5'],
            'telepon'          => ['nullable', 'regex:/^[0-9+\-\s()]+$/', 'max:20'],
            'kelurahan'        => ['required', 'string', 'max:100'],
            'kecamatan'        => ['required', 'string', 'max:100'],
            'kabupaten_kota'   => ['required', 'string', 'max:100'],
            'provinsi'         => ['required', 'string', 'max:100'],
            'website'          => ['nullable', 'url', 'max:100'],
            'email'            => ['nullable', 'email:rfc', 'max:100'],
            'kurikulum'        => ['required', 'string', 'max:50'],
            'akreditasi'       => ['required', Rule::in(['A', 'B', 'C', 'TT'])],
            'logo'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kepalasekolah_id' => [
                'required',
                'exists:kepala_sekolahs,kepalasekolah_id',
                Rule::unique('sekolahs', 'kepalasekolah_id')->ignore($sekolah->sekolah_id, 'sekolah_id')
            ],
        ], $this->pesanValidasi());
        
        // Cek jika mengunggah logo baru
        if ($request->hasFile('logo')) {
            if ($sekolah->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($sekolah->logo)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($sekolah->logo);
            }
            $file = $request->file('logo');
            $namaFile = 'logo-' . \Illuminate\Support\Str::slug($request->nama_sekolah) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $validated['logo'] = $file->storeAs('sekolah_logo', $namaFile, 'public');
        }
        $sekolah->update($validated);

        return redirect()->route('sekolah.index')
            ->with('success', 'Data ' . $sekolah->nama_sekolah . ' berhasil diperbarui!');
    }

    /**
     * Menghapus data sekolah
     */
    public function destroy($id)
    {
        $sekolah = Sekolah::findOrFail($id);
        $nama = $sekolah->nama_sekolah;
        $sekolah->delete();

        return redirect()->route('sekolah.index')
            ->with('success', 'Data ' . $nama . ' berhasil dihapus!');
    }

    /**
     * Fitur Tambahan: Simpan Cepat Kepala Sekolah (Jika tabel Kepala Sekolah masih kosong)
     */
    public function storeKepsekCepat(Request $request)
    {
        $validated = $request->validate([
            'nama'   => ['required', 'string', 'max:100'],
            'nip'    => ['nullable', 'digits:18', 'unique:kepala_sekolahs,nip'],
            'no_tlp' => ['required', 'regex:/^[0-9+\-\s()]+$/', 'max:20'],
            'alamat' => ['required', 'string', 'max:500'],
        ], [
            'nip.digits' => 'NIP harus berjumlah tepat 18 digit angka.',
            'nip.unique' => 'NIP tersebut sudah terdaftar.',
        ]);

        KepalaSekolah::create($validated);

        return redirect()->route('sekolah.index')
            ->with('success', 'Data Kepala Sekolah berhasil ditambahkan! Silakan lanjutkan mengisi form Sekolah.');
    }

    /**
     * Fungsi Private: Membersihkan tag HTML berbahaya (Anti-XSS)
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
     * Kumpulan Pesan Validasi Kustom Bahasa Indonesia
     */
    private function pesanValidasi(): array
    {
        return [
            'nama_sekolah.required'     => 'Nama sekolah wajib diisi.',
            'npsn.required'             => 'NPSN wajib diisi.',
            'npsn.digits'               => 'NPSN harus berupa 8 digit angka (Standar Kemendikbud).',
            'npsn.unique'               => 'NPSN ini sudah terdaftar pada sekolah lain.',
            'kode_pos.digits'           => 'Kode Pos harus berupa 5 digit angka.',
            'telepon.regex'             => 'Format nomor telepon tidak valid.',
            'website.url'               => 'Website harus diawali dengan http:// atau https://',
            'email.email'               => 'Format alamat email tidak valid.',
            'kepalasekolah_id.required' => 'Kepala Sekolah wajib dipilih.',
            'kepalasekolah_id.unique'   => 'Kepala Sekolah yang dipilih sudah menangani sekolah lain (Aturan 1:1).',
        ];
    }
}
