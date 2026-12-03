<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Pengaturan;
use App\Models\WaliKelas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WaliKelasController extends Controller
{
    public function index()
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.wali_kelas.index', [
                'pengaturanAktif'    => null,
                'daftarKelas'        => collect(),
                'waliPerKelas'       => collect(),
                'guruTersedia'       => collect(),
                'daftarPengaturan'   => collect(),
            ]);
        }

        $daftarKelas = Kelas::with('jurusan')
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get();

        // Wali kelas yang sudah terpasang pada TA/Semester aktif [kelas_id => WaliKelas]
        $waliPerKelas = WaliKelas::with('guru')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->get()
            ->keyBy('kelas_id');

        // Ambil guru yang BELUM menjadi wali kelas di kelas mana pun pada TA/Semester aktif
        $guruTerpakaiIds = $waliPerKelas->pluck('guru_id')->toArray();
        $guruTersedia    = Guru::whereNotIn('id', $guruTerpakaiIds)
            ->orderBy('nama_lengkap', 'asc')
            ->get();

        // Daftar TA/Semester sebelumnya untuk fitur Salin / Naikkan Wali Kelas
        $daftarPengaturan = Pengaturan::where('pengaturan_id', '!=', $pengaturanAktif->pengaturan_id)
            ->orderBy('pengaturan_id', 'desc')
            ->get();

        return view('admin.wali_kelas.index', compact(
            'pengaturanAktif',
            'daftarKelas',
            'waliPerKelas',
            'guruTersedia',
            'daftarPengaturan'
        ));
    }

    // Simpan / Ganti Wali Kelas untuk 1 Kelas
    public function store(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_id' => ['required', 'exists:kelas,kelas_id'],
            'guru_id'  => ['required', 'exists:gurus,id'],
        ], [
            'kelas_id.required' => 'Kelas tidak valid.',
            'guru_id.required'  => 'Pilih guru sebagai wali kelas.',
        ]);

        // Pastikan guru belum menjadi wali di kelas LAIN pada TA/Semester aktif
        $sudahDipakai = WaliKelas::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->where('guru_id', $request->guru_id)
            ->where('kelas_id', '!=', $request->kelas_id)
            ->exists();

        if ($sudahDipakai) {
            return redirect()->back()
                ->with('error', 'Guru tersebut sudah menjadi wali kelas di kelas lain pada Tahun Pelajaran aktif!');
        }

        WaliKelas::updateOrCreate(
            [
                'pengaturan_id' => $pengaturanAktif->pengaturan_id,
                'kelas_id'      => $request->kelas_id,
            ],
            [
                'guru_id' => $request->guru_id,
            ]
        );

        return redirect()->route('wali-kelas.index')
            ->with('success', 'Wali kelas berhasil ditetapkan!');
    }

    // Hapus Penetapan Wali Kelas
    public function destroy($id)
    {
        $wali = WaliKelas::findOrFail($id);
        $wali->delete();

        return redirect()->route('wali-kelas.index')
            ->with('success', 'Wali kelas berhasil dilepas dari kelas tersebut.');
    }

    // Ikutkan / Salin Wali Kelas dari TA atau Semester Sebelumnya
    public function salinNaikKelas(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'sumber_pengaturan_id' => ['required', 'exists:pengaturans,pengaturan_id'],
            'mode'                 => ['required', 'in:salin_sama,naik_tingkat'],
        ]);

        $sumberWali = WaliKelas::with('kelas')
            ->where('pengaturan_id', $request->sumber_pengaturan_id)
            ->get();

        if ($sumberWali->isEmpty()) {
            return redirect()->back()
                ->with('error', 'Tidak ada data wali kelas pada Tahun Pelajaran/Semester sumber yang dipilih.');
        }

        // Ambil semua kelas untuk pencocokan saat naik tingkat
        $semuaKelas = Kelas::all();

        DB::beginTransaction();
        try {
            $berhasil = 0;
            $dilewati = 0;

            foreach ($sumberWali as $item) {
                $kelasLama = $item->kelas;
                if (!$kelasLama) continue;

                $targetKelasId = null;

                if ($request->mode === 'salin_sama') {
                    // Mode ganti semester (Ganjil -> Genap): kelas tetap sama
                    $targetKelasId = $kelasLama->kelas_id;
                } else {
                    // Mode naik kelas (X -> XI, XI -> XII, XII dilewati karena lulus)
                    if ($kelasLama->angkatan === 'XII') {
                        $dilewati++;
                        continue;
                    }

                    $targetAngkatan = $kelasLama->angkatan === 'X' ? 'XI' : 'XII';
                    // Ganti awalan "X " menjadi "XI " atau "XI " menjadi "XII " pada nama kelas
                    $polaNamaBaru = preg_replace('/^' . $kelasLama->angkatan . '\b/i', $targetAngkatan, trim($kelasLama->nama_kelas));

                    $kelasTujuan = $semuaKelas->first(function ($k) use ($kelasLama, $targetAngkatan, $polaNamaBaru) {
                        return $k->angkatan === $targetAngkatan
                            && $k->jurusan_id === $kelasLama->jurusan_id
                            && strcasecmp(trim($k->nama_kelas), trim($polaNamaBaru)) === 0;
                    });

                    if (!$kelasTujuan) {
                        $dilewati++;
                        continue;
                    }

                    $targetKelasId = $kelasTujuan->kelas_id;
                }

                // Cek apakah kelas tujuan atau guru sudah terpakai di TA aktif
                $bentrok = WaliKelas::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                    ->where(function ($q) use ($targetKelasId, $item) {
                        $q->where('kelas_id', $targetKelasId)
                          ->orWhere('guru_id', $item->guru_id);
                    })
                    ->exists();

                if ($bentrok) {
                    $dilewati++;
                    continue;
                }

                WaliKelas::create([
                    'pengaturan_id' => $pengaturanAktif->pengaturan_id,
                    'kelas_id'      => $targetKelasId,
                    'guru_id'       => $item->guru_id,
                ]);
                $berhasil++;
            }

            DB::commit();

            $pesan = "{$berhasil} wali kelas berhasil diterapkan ke Tahun Pelajaran/Semester aktif.";
            if ($dilewati > 0) {
                $pesan .= " ({$dilewati} data dilewati karena kelas XII lulus, kelas tujuan belum ada, atau sudah terisi).";
            }

            return redirect()->route('wali-kelas.index')->with('success', $pesan);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memproses data wali kelas: ' . $e->getMessage());
        }
    }
}