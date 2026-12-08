<?php

namespace App\Http\Controllers;

use App\Models\KepalaSekolah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class KepalaSekolahController extends Controller
{
    public function index()
    {
        $kepalaSekolahs = KepalaSekolah::with('sekolah')->latest()->get();

        return view('admin.kepala_sekolah.index', compact('kepalaSekolahs'));
    }

    public function store(Request $request)
    {
        // 1. Sanitasi Input Teks (Anti-XSS)
        $this->sanitizeInput($request);

        // 2. Validasi Input Ketat
        $validated = $request->validate([
            'nama'          => ['required', 'string', 'min:3', 'max:100'],
            'nip'           => ['nullable', 'digits:18', 'unique:kepala_sekolahs,nip'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama'         => ['required', Rule::in(['Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'email'         => ['required', 'email', 'max:100', 'unique:kepala_sekolahs,email'],
            'no_tlp'        => ['required', 'regex:/^[0-9+\-\s()]+$/', 'min:8', 'max:20'],
            'alamat'        => ['required', 'string', 'min:5', 'max:500'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'], // Maks 2MB
        ], $this->pesanValidasi());

        $validated['nip'] = $validated['nip'] ?: null;

        // 3. Proses Upload Foto (Jika ada)
        if ($request->hasFile('foto')) {
            $file = $request->file('foto');
            // Ubah nama file menjadi slug dari nama kepala sekolah + waktu agar unik
            $namaFile = \Illuminate\Support\Str::slug($request->nama) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $validated['foto'] = $file->storeAs('kepala_sekolah', $namaFile, 'public');
        }

        KepalaSekolah::create($validated);

        return redirect()->route('kepala-sekolah.index')
            ->with('success', 'Data Kepala Sekolah berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $kepsek = KepalaSekolah::findOrFail($id);

        // 1. Sanitasi Input Teks
        $this->sanitizeInput($request);

        // 2. Validasi Input
        $validated = $request->validate([
            'nama'          => ['required', 'string', 'min:3', 'max:100'],
            'nip'           => [
                'nullable',
                'digits:18',
                Rule::unique('kepala_sekolahs', 'nip')->ignore($kepsek->kepalasekolah_id, 'kepalasekolah_id')
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'agama'         => ['required', Rule::in(['Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'])],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'email'         => [
                'required',
                'email',
                'max:100',
                Rule::unique('kepala_sekolahs', 'email')->ignore($kepsek->kepalasekolah_id, 'kepalasekolah_id')
            ],
            'no_tlp'        => ['required', 'regex:/^[0-9+\-\s()]+$/', 'min:8', 'max:20'],
            'alamat'        => ['required', 'string', 'min:5', 'max:500'],
            'foto'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], $this->pesanValidasi());

        $validated['nip'] = $validated['nip'] ?: null;
        // 3. Cek jika user mengunggah foto baru
        if ($request->hasFile('foto')) {
            // Hapus foto lama dari storage jika ada
            if ($kepsek->foto && Storage::disk('public')->exists($kepsek->foto)) {
                Storage::disk('public')->delete($kepsek->foto);
            }
            $file = $request->file('foto');
            $namaFile = \Illuminate\Support\Str::slug($request->nama) . '-' . time() . '.' . $file->getClientOriginalExtension();
            $validated['foto'] = $file->storeAs('kepala_sekolah', $namaFile, 'public');
        }

        $kepsek->update($validated);

        return redirect()->route('kepala-sekolah.index')
            ->with('success', 'Data ' . $kepsek->nama . ' berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $kepsek = KepalaSekolah::with('sekolah')->findOrFail($id);

        // Proteksi Relasi 1:1
        if ($kepsek->sekolah) {
            return redirect()->route('kepala-sekolah.index')
                ->with('error', 'Gagal menghapus! ' . $kepsek->nama . ' masih menjabat di ' . $kepsek->sekolah->nama_sekolah . '.');
        }

        // Hapus file foto dari storage jika ada
        if ($kepsek->foto && Storage::disk('public')->exists($kepsek->foto)) {
            Storage::disk('public')->delete($kepsek->foto);
        }

        $nama = $kepsek->nama;
        $kepsek->delete();

        return redirect()->route('kepala-sekolah.index')
            ->with('success', 'Data Kepala Sekolah ' . $nama . ' berhasil dihapus!');
    }

    private function sanitizeInput(Request $request)
    {
        $input = $request->except(['foto']);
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
            'nama.required'          => 'Nama lengkap Kepala Sekolah wajib diisi.',
            'nip.digits'             => 'NIP harus berjumlah tepat 18 digit angka.',
            'nip.unique'             => 'NIP tersebut sudah terdaftar.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'agama.required'         => 'Agama wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.before'   => 'Tanggal lahir tidak valid.',
            'email.required'         => 'Alamat email wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email ini sudah digunakan oleh Kepala Sekolah lain.',
            'no_tlp.required'        => 'Nomor telepon wajib diisi.',
            'alamat.required'        => 'Alamat tempat tinggal wajib diisi.',
            'foto.image'             => 'File yang diunggah harus berupa gambar.',
            'foto.mimes'             => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max'               => 'Ukuran foto maksimal 2 MB.',
        ];
    }

    public function show($id)
{
    // $kepsek = KepalaSekolah::with('sekolah')->findOrFail($id);

    // // Kirim response dalam bentuk JSON agar bisa dibaca oleh JavaScript Modal
    // return response()->json([
    //     'success' => true,
    //     'data' => [
    //         'nama'          => $kepsek->nama,
    //         'nip'           => $kepsek->nip ?? 'Non-NIP / Swasta',
    //         'jenis_kelamin' => $kepsek->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
    //         'agama'         => $kepsek->agama,
    //         'tanggal_lahir' => \Carbon\Carbon::parse($kepsek->tanggal_lahir)->translatedFormat('d F Y'),
    //         'email'         => $kepsek->email,
    //         'no_tlp'        => $kepsek->no_tlp,
    //         'alamat'        => $kepsek->alamat,
    //         'foto'          => $kepsek->foto ? asset('storage/' . $kepsek->foto) : null,
    //         'nama_sekolah'  => $kepsek->sekolah ? $kepsek->sekolah->nama_sekolah : null,
    //     ]
    // ]);
    $kepsek = KepalaSekolah::with('sekolah')->findOrFail($id);

    return response()->json([
        'success' => true,
        'data' => [
            'nama'          => $kepsek->nama,
            'nip'           => $kepsek->nip ?? 'Non-NIP / Swasta',
            'jenis_kelamin' => $kepsek->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan',
            'agama'         => $kepsek->agama,
            'tanggal_lahir' => \Carbon\Carbon::parse($kepsek->tanggal_lahir)->translatedFormat('d F Y'),
            'email'         => $kepsek->email,
            'no_tlp'        => $kepsek->no_tlp,
            'alamat'        => $kepsek->alamat,
            'foto'          => $kepsek->foto ? asset('storage/' . $kepsek->foto) : null,
            'nama_sekolah'  => $kepsek->sekolah ? $kepsek->sekolah->nama_sekolah : null,
        ]
    ]);
}


}
