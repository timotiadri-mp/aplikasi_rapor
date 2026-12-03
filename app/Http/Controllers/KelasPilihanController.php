<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\AnggotaKelasPilihan;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KelasPilihan;
use App\Models\MataPelajaran;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KelasPilihanController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            $daftarMapelPilihan = MataPelajaran::where('kelompok', 'like', '%Pilihan%')
                ->orderBy('kode_mapel', 'asc')
                ->get();
            return view('admin.kelas_pilihan.index', [
                'pengaturanAktif'    => null,
                'mapelPilihans'      => collect(),
                'gurus'              => collect(),
                'daftarKelasPilihan' => collect(),
                'selectedKelas'      => null,
                'kelasAsalList'      => collect(),
                'siswaTersedia'      => collect(),
                'anggotaTerdaftar'   => collect(),
                'filterKelasAsalId'  => null,
            ]);
        }

        // 1. Ambil Master Mapel kelompok 'Pilihan'
        $mapelPilihans = MataPelajaran::where('kelompok', 'Pilihan')
            ->orderBy('nama_mapel', 'asc')
            ->get();

        $gurus = Guru::orderBy('nama_lengkap', 'asc')->get();

        $daftarKelasPilihan = KelasPilihan::with(['mataPelajaran', 'guru'])
            ->withCount('anggotas')
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas_pilihan', 'asc')
            ->get();

        // Jika user mengklik kelola peserta pada salah satu kelas pilihan
        $selectedId        = $request->get('kelas_pilihan_id');
        $filterKelasAsalId = $request->get('kelas_asal_id');
        $selectedKelas     = null;
        $kelasAsalList     = collect();
        $siswaTersedia     = collect();
        $anggotaTerdaftar  = collect();

        if ($selectedId) {
            $selectedKelas = KelasPilihan::with(['mataPelajaran', 'guru'])
                ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                ->find($selectedId);

            if ($selectedKelas) {
                // Daftar kelas reguler sesuai tingkat/angkatan kelas pilihan ini
                $kelasAsalList = Kelas::where('angkatan', $selectedKelas->angkatan)
                    ->orderBy('nama_kelas', 'asc')
                    ->get();

                // Siswa yang sudah masuk ke kelas pilihan ini
                $anggotaTerdaftar = AnggotaKelasPilihan::with(['siswa', 'kelasAsal'])
                    ->where('kelas_pilihan_id', $selectedKelas->id)
                    ->get()
                    ->sortBy(fn($a) => ($a->kelasAsal->nama_kelas ?? '') . '-' . ($a->siswa->nama_lengkap ?? ''))
                    ->values();

                // Ambil semua siswa_id yang SUDAH masuk ke kelas pilihan MANA PUN pada TA Aktif
                $sudahMasukIds = AnggotaKelasPilihan::whereHas('kelasPilihan', function ($q) use ($pengaturanAktif) {
                    $q->where('pengaturan_id', $pengaturanAktif->pengaturan_id);
                })
                    ->pluck('siswa_id')
                    ->toArray();

                // Jika kelas asal dipilih, tampilkan siswa dari kelas asal tsb yang belum masuk
                if ($filterKelasAsalId) {
                    $siswaTersedia = AnggotaKelas::with('siswa')
                        ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                        ->where('kelas_id', $filterKelasAsalId)
                        ->whereNotIn('siswa_id', $sudahMasukIds)
                        ->get()
                        ->filter(fn($ak) => $ak->siswa !== null)
                        ->sortBy(fn($ak) => $ak->siswa->nama_lengkap)
                        ->values();
                }
            }
        }

        return view('admin.kelas_pilihan.index', compact(
            'pengaturanAktif',
            'mapelPilihans',
            'gurus',
            'daftarKelasPilihan',
            'selectedKelas',
            'kelasAsalList',
            'siswaTersedia',
            'anggotaTerdaftar',
            'filterKelasAsalId'
        ));
    }

    // Simpan Kelas Mapel Pilihan Baru
    public function store(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $validated = $request->validate([
            'mata_pelajaran_id'  => ['required', 'exists:mata_pelajarans,id'],
            'nama_mapel_pilihan' => ['required', 'string', 'max:150'],
            'angkatan'           => ['required', Rule::in(['X', 'XI', 'XII'])],
            'nama_kelas_pilihan' => ['required', 'string', 'max:100'],
            'guru_id'            => ['required', 'exists:gurus,id'],
        ], [
            'mata_pelajaran_id.required'  => 'Pilih mata pelajaran pilihan.',
            'nama_mapel_pilihan.required' => 'Nama mata pelajaran pilihan wajib diisi.',
            'nama_kelas_pilihan.required' => 'Nama kelas pilihan wajib diisi.',
            'guru_id.required'            => 'Pilih guru pengampu.',
        ]);

        $kelas = KelasPilihan::create([
            'pengaturan_id'      => $pengaturanAktif->pengaturan_id,
            'mata_pelajaran_id'  => $validated['mata_pelajaran_id'],
            'nama_mapel_pilihan' => trim(strip_tags($validated['nama_mapel_pilihan'])),
            'angkatan'           => $validated['angkatan'],
            'nama_kelas_pilihan' => trim(strip_tags($validated['nama_kelas_pilihan'])),
            'guru_id'            => $validated['guru_id'],
        ]);

        return redirect()->route('kelas-pilihan.index', ['kelas_pilihan_id' => $kelas->id])
            ->with('success', 'Kelas Mapel Pilihan "' . $kelas->nama_kelas_pilihan . '" berhasil dibuat!');
    }

    // Update Kelas Mapel Pilihan
    public function update(Request $request, $id)
    {
        $kelas = KelasPilihan::findOrFail($id);

        $validated = $request->validate([
            'mata_pelajaran_id'  => ['required', 'exists:mata_pelajarans,id'],
            'nama_mapel_pilihan' => ['required', 'string', 'max:150'],
            'angkatan'           => ['required', Rule::in(['X', 'XI', 'XII'])],
            'nama_kelas_pilihan' => ['required', 'string', 'max:100'],
            'guru_id'            => ['required', 'exists:gurus,id'],
        ], [
            'mata_pelajaran_id.required'  => 'Pilih mata pelajaran pilihan.',
            'nama_mapel_pilihan.required' => 'Nama mata pelajaran pilihan wajib diisi.',
            'nama_kelas_pilihan.required' => 'Nama kelas pilihan wajib diisi.',
            'guru_id.required'            => 'Pilih guru pengampu.',
        ]);

        $kelas->update([
            'mata_pelajaran_id'  => $validated['mata_pelajaran_id'],
            'nama_mapel_pilihan' => trim(strip_tags($validated['nama_mapel_pilihan'])),
            'angkatan'           => $validated['angkatan'],
            'nama_kelas_pilihan' => trim(strip_tags($validated['nama_kelas_pilihan'])),
            'guru_id'            => $validated['guru_id'],
        ]);

        return redirect()->route('kelas-pilihan.index', ['kelas_pilihan_id' => $kelas->id])
            ->with('success', 'Kelas Mapel Pilihan "' . $kelas->nama_kelas_pilihan . '" berhasil diperbarui!');
    }

    // Hapus Kelas Mapel Pilihan
    public function destroy($id)
    {
        $kelas = KelasPilihan::findOrFail($id);
        $nama  = $kelas->nama_kelas_pilihan;
        $kelas->delete();

        return redirect()->route('kelas-pilihan.index')
            ->with('success', 'Kelas Mapel Pilihan "' . $nama . '" berhasil dihapus.');
    }

    // Tambah Siswa (Batch) ke Kelas Mapel Pilihan
    public function storeAnggota(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'kelas_pilihan_id' => ['required', 'exists:kelas_pilihans,id'],
            'kelas_asal_id'    => ['required', 'exists:kelas,kelas_id'],
            'siswa_ids'        => ['required', 'array', 'min:1'],
            'siswa_ids.*'      => ['exists:siswas,id'],
        ], [
            'siswa_ids.required' => 'Centang minimal satu siswa untuk dimasukkan ke kelas pilihan.',
        ]);

        // Ambil daftar siswa yang sudah terdaftar di kelas pilihan lain pada TA aktif
        $sudahTerdaftarIds = AnggotaKelasPilihan::whereHas('kelasPilihan', function ($q) use ($pengaturanAktif) {
            $q->where('pengaturan_id', $pengaturanAktif->pengaturan_id);
        })
            ->whereIn('siswa_id', $request->siswa_ids)
            ->pluck('siswa_id')
            ->toArray();

        $ditambahkan = 0;
        $dilewati    = 0;

        foreach ($request->siswa_ids as $siswaId) {
            if (in_array($siswaId, $sudahTerdaftarIds)) {
                $dilewati++;
                continue;
            }

            AnggotaKelasPilihan::create([
                'kelas_pilihan_id' => $request->kelas_pilihan_id,
                'siswa_id'         => $siswaId,
                'kelas_asal_id'    => $request->kelas_asal_id,
            ]);
            $ditambahkan++;
        }

        $redirect = redirect()->route('kelas-pilihan.index', [
            'kelas_pilihan_id' => $request->kelas_pilihan_id,
            'kelas_asal_id'    => $request->kelas_asal_id,
        ]);

        if ($ditambahkan === 0 && $dilewati > 0) {
            return $redirect->with('error', 'Gagal menambahkan: semua siswa yang dipilih sudah terdaftar di kelas mata pelajaran pilihan lain.');
        }

        $pesan = "{$ditambahkan} siswa berhasil dimasukkan ke kelas pilihan!";
        if ($dilewati > 0) {
            $pesan .= " ({$dilewati} siswa dilewati karena sudah terdaftar di kelas pilihan lain).";
        }

        return $redirect->with('success', $pesan);
    }

    // Keluarkan 1 Siswa dari Kelas Mapel Pilihan
    public function destroyAnggota($id)
    {
        $anggota = AnggotaKelasPilihan::findOrFail($id);
        $kelasPilihanId = $anggota->kelas_pilihan_id;
        $anggota->delete();

        return redirect()->route('kelas-pilihan.index', ['kelas_pilihan_id' => $kelasPilihanId])
            ->with('success', 'Siswa berhasil dikeluarkan dari kelas pilihan.');
    }
}
