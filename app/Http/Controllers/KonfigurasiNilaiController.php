<?php

namespace App\Http\Controllers;

use App\Models\IntervalKktp;
use App\Models\KonfigurasiNilai;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

class KonfigurasiNilaiController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.konfigurasi_nilai.index', [
                'pengaturanAktif' => null,
                'daftarGuruMapel' => collect(),
                'selectedGuruId'  => null,
                'selectedMapelId' => null,
                'konfigurasi'     => null,
            ]);
        }

        // Ambil daftar unik (Guru + Mata Pelajaran) yang sudah di-plotting pada TA Aktif
        $daftarGuruMapel = Pembelajaran::with(['guru', 'mataPelajaran'])
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->select('guru_id', 'mata_pelajaran_id')
            ->distinct()
            ->get()
            ->sortBy(fn($item) => ($item->guru->nama_lengkap ?? '') . '-' . ($item->mataPelajaran->nama_mapel ?? ''))
            ->values();

        // Tangkap pilihan guru_mapel dari dropdown (format: "guruId_mapelId")
        $selectedGuruId  = $request->get('guru_id');
        $selectedMapelId = $request->get('mata_pelajaran_id');

        if ($request->filled('guru_mapel') && str_contains($request->guru_mapel, '_')) {
            [$selectedGuruId, $selectedMapelId] = explode('_', $request->guru_mapel);
        }

        $konfigurasi = null;

        if ($selectedGuruId && $selectedMapelId) {
            // Ambil atau buat konfigurasi default untuk Guru & Mapel terpilih
            $konfigurasi = KonfigurasiNilai::firstOrCreate(
                [
                    'pengaturan_id'     => $pengaturanAktif->pengaturan_id,
                    'guru_id'           => $selectedGuruId,
                    'mata_pelajaran_id' => $selectedMapelId,
                ],
                [
                    'bobot_sumatif' => 60,
                    'bobot_sas'     => 40,
                ]
            );

            // Jika interval KKTP masih kosong, isi otomatis dengan template default
            if ($konfigurasi->intervals()->count() === 0) {
                $konfigurasi->intervals()->createMany([
                    ['predikat' => 'D', 'nilai_min' => 0,  'nilai_max' => 70,  'deskripsi' => 'Mencapai kompetensi Berkembang dalam'],
                    ['predikat' => 'C', 'nilai_min' => 71, 'nilai_max' => 80,  'deskripsi' => 'Mencapai kompetensi Layak dalam'],
                    ['predikat' => 'B', 'nilai_min' => 81, 'nilai_max' => 90,  'deskripsi' => 'Mencapai kompetensi Cakap dalam'],
                    ['predikat' => 'A', 'nilai_min' => 91, 'nilai_max' => 100, 'deskripsi' => 'Mencapai kompetensi Mahir dalam'],
                ]);
            }

            $konfigurasi->load(['intervals', 'guru', 'mataPelajaran']);
        }

        return view('admin.konfigurasi_nilai.index', compact(
            'pengaturanAktif',
            'daftarGuruMapel',
            'selectedGuruId',
            'selectedMapelId',
            'konfigurasi'
        ));
    }

    public function updateBobot(Request $request, $id)
    {
        $konfigurasi = KonfigurasiNilai::findOrFail($id);

        $validated = $request->validate([
            'bobot_sumatif' => ['required', 'integer', 'min:0', 'max:100'],
            'bobot_sas'     => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'bobot_sumatif.required' => 'Persentase Rata-rata Sumatif wajib diisi.',
            'bobot_sas.required'     => 'Persentase SAS (Teori/Project) wajib diisi.',
        ]);

        if (($validated['bobot_sumatif'] + $validated['bobot_sas']) !== 100) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Total persentase Rata-rata Sumatif dan SAS harus tepat 100%!');
        }

        $konfigurasi->update($validated);

        return redirect()->route('konfigurasi-nilai.index', [
            'guru_id'           => $konfigurasi->guru_id,
            'mata_pelajaran_id' => $konfigurasi->mata_pelajaran_id,
        ])->with('success', 'Rasio persentase nilai berhasil diperbarui!');
    }

    public function storeInterval(Request $request)
    {
        $this->sanitizeInput($request);

        $validated = $request->validate([
            'konfigurasi_nilai_id' => ['required', 'exists:konfigurasi_nilais,id'],
            'predikat'             => ['required', 'string', 'max:5'],
            'nilai_min'            => ['required', 'integer', 'min:0', 'max:100'],
            'nilai_max'            => ['required', 'integer', 'min:0', 'max:100', 'gte:nilai_min'],
            'deskripsi'            => ['required', 'string', 'max:255'],
        ], $this->pesanValidasiInterval());

        $validated['predikat'] = strtoupper($validated['predikat']);

        $interval    = IntervalKktp::create($validated);
        $konfigurasi = $interval->konfigurasiNilai;

        return redirect()->route('konfigurasi-nilai.index', [
            'guru_id'           => $konfigurasi->guru_id,
            'mata_pelajaran_id' => $konfigurasi->mata_pelajaran_id,
        ])->with('success', 'Interval KKTP predikat ' . $validated['predikat'] . ' berhasil ditambahkan!');
    }

    public function updateInterval(Request $request, $id)
    {
        $interval    = IntervalKktp::with('konfigurasiNilai')->findOrFail($id);
        $konfigurasi = $interval->konfigurasiNilai;

        $this->sanitizeInput($request);

        $validated = $request->validate([
            'predikat'  => ['required', 'string', 'max:5'],
            'nilai_min' => ['required', 'integer', 'min:0', 'max:100'],
            'nilai_max' => ['required', 'integer', 'min:0', 'max:100', 'gte:nilai_min'],
            'deskripsi' => ['required', 'string', 'max:255'],
        ], $this->pesanValidasiInterval());

        $validated['predikat'] = strtoupper($validated['predikat']);
        $interval->update($validated);

        return redirect()->route('konfigurasi-nilai.index', [
            'guru_id'           => $konfigurasi->guru_id,
            'mata_pelajaran_id' => $konfigurasi->mata_pelajaran_id,
        ])->with('success', 'Interval KKTP predikat ' . $validated['predikat'] . ' berhasil diperbarui!');
    }

    public function destroyInterval($id)
    {
        $interval    = IntervalKktp::with('konfigurasiNilai')->findOrFail($id);
        $konfigurasi = $interval->konfigurasiNilai;
        $predikat    = $interval->predikat;

        $interval->delete();

        return redirect()->route('konfigurasi-nilai.index', [
            'guru_id'           => $konfigurasi->guru_id,
            'mata_pelajaran_id' => $konfigurasi->mata_pelajaran_id,
        ])->with('success', 'Interval KKTP predikat ' . $predikat . ' berhasil dihapus!');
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

    private function pesanValidasiInterval(): array
    {
        return [
            'predikat.required'  => 'Predikat wajib diisi (misal: A, B, C, D).',
            'nilai_min.required' => 'Nilai batas bawah wajib diisi.',
            'nilai_max.required' => 'Nilai batas atas wajib diisi.',
            'nilai_max.gte'      => 'Nilai batas atas harus lebih besar atau sama dengan batas bawah.',
            'deskripsi.required' => 'Deskripsi capaian kompetensi wajib diisi.',
        ];
    }
}