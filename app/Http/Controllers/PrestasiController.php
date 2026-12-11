<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKelas;
use App\Models\Pengaturan;
use App\Models\Prestasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PrestasiController extends Controller
{
    public function index(Request $request)
    {
        $waliKelas        = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif  = Pengaturan::where('is_active', true)->first();
        $daftarPengaturan = Pengaturan::orderBy('pengaturan_id', 'desc')->get();

        if (!$pengaturanAktif) {
            return view('admin.prestasi.index', [
                'pengaturanAktif'    => null,
                'daftarPengaturan'   => $daftarPengaturan,
                'filterPengaturanId' => null,
                'prestasis'          => collect(),
                'daftarSiswa'        => collect(),
                'search'             => null,
                'filterKategori'     => null,
                'filterTingkat'      => null,
            ]);
        }

        $search             = $request->get('search');
        $filterKategori     = $request->get('kategori');
        $filterTingkat      = $request->get('tingkat');
        $filterPengaturanId = $waliKelas
            ? $pengaturanAktif->pengaturan_id
            : $request->get('pengaturan_id', $pengaturanAktif->pengaturan_id);

        // Jika Wali Kelas, ambil daftar siswa khusus kelas perwaliannya
        $anggotaQuery = AnggotaKelas::with(['siswa', 'kelas'])
            ->where('pengaturan_id', $pengaturanAktif->pengaturan_id);

        if ($waliKelas) {
            $anggotaQuery->where('kelas_id', $waliKelas->kelas_id);
        }

        $daftarSiswa = $anggotaQuery->get()
            ->filter(fn($ak) => $ak->siswa !== null)
            ->sortBy(fn($ak) => ($ak->kelas->nama_kelas ?? '') . '-' . $ak->siswa->nama_lengkap)
            ->values();

        $siswaIdsKelas = $daftarSiswa->pluck('siswa_id')->toArray();

        $prestasis = Prestasi::with(['siswas', 'pengaturan'])
            ->when($filterPengaturanId && $filterPengaturanId !== 'semua', function ($q) use ($filterPengaturanId) {
                $q->where('pengaturan_id', $filterPengaturanId);
            })
            ->when($waliKelas, function ($q) use ($siswaIdsKelas) {
                $q->whereHas('siswas', fn($sq) => $sq->whereIn('siswas.id', $siswaIdsKelas));
            })
            ->when($filterKategori, fn($q, $v) => $q->where('kategori', $v))
            ->when($filterTingkat, fn($q, $v) => $q->where('tingkat', $v))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('jenis_lomba', 'like', "%{$search}%")
                        ->orWhere('penyelenggara', 'like', "%{$search}%")
                        ->orWhere('hasil', 'like', "%{$search}%")
                        ->orWhereHas('siswas', function ($sq) use ($search) {
                            $sq->where('nama_lengkap', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.prestasi.index', compact(
            'pengaturanAktif',
            'daftarPengaturan',
            'filterPengaturanId',
            'prestasis',
            'daftarSiswa',
            'search',
            'filterKategori',
            'filterTingkat'
        ));
    }

    public function store(Request $request)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $validated = $this->validasiInput($request);

        if ($waliKelas) {
            $this->authorizeSiswaKelas($validated['siswa_ids'], $pengaturanAktif->pengaturan_id, $waliKelas->kelas_id);
        }

        DB::beginTransaction();
        try {
            $prestasi = Prestasi::create([
                'pengaturan_id' => $waliKelas
                    ? $pengaturanAktif->pengaturan_id
                    : ($validated['pengaturan_id'] ?? $pengaturanAktif->pengaturan_id),
                'kategori'      => $validated['kategori'],
                'jenis_lomba'   => trim(strip_tags($validated['jenis_lomba'])),
                'penyelenggara' => trim(strip_tags($validated['penyelenggara'])),
                'hasil'         => trim(strip_tags($validated['hasil'])),
                'tingkat'       => $validated['tingkat'],
                'keterangan'    => isset($validated['keterangan']) && trim($validated['keterangan']) !== ''
                    ? trim(strip_tags($validated['keterangan']))
                    : null,
            ]);

            $prestasi->siswas()->sync($validated['siswa_ids']);

            DB::commit();

            $redirectUrl = $waliKelas ? route('guru.wali-kelas.prestasi.index') : route('prestasi.index');

            return redirect($redirectUrl)
                ->with('success', 'Data prestasi "' . $prestasi->jenis_lomba . '" berhasil ditambahkan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan prestasi: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();
        $prestasi        = Prestasi::with('siswas')->findOrFail($id);

        $validated = $this->validasiInput($request);

        if ($waliKelas) {
            // Pastikan prestasi lama maupun siswa baru berasal dari kelas perwaliannya
            $siswaLamaIds = $prestasi->siswas->pluck('id')->toArray();
            $this->authorizeSiswaKelas($siswaLamaIds, $pengaturanAktif->pengaturan_id, $waliKelas->kelas_id);
            $this->authorizeSiswaKelas($validated['siswa_ids'], $pengaturanAktif->pengaturan_id, $waliKelas->kelas_id);
        }

        DB::beginTransaction();
        try {
            $prestasi->update([
                'pengaturan_id' => $waliKelas
                    ? $prestasi->pengaturan_id
                    : ($validated['pengaturan_id'] ?? $prestasi->pengaturan_id),
                'kategori'      => $validated['kategori'],
                'jenis_lomba'   => trim(strip_tags($validated['jenis_lomba'])),
                'penyelenggara' => trim(strip_tags($validated['penyelenggara'])),
                'hasil'         => trim(strip_tags($validated['hasil'])),
                'tingkat'       => $validated['tingkat'],
                'keterangan'    => isset($validated['keterangan']) && trim($validated['keterangan']) !== ''
                    ? trim(strip_tags($validated['keterangan']))
                    : null,
            ]);

            $prestasi->siswas()->sync($validated['siswa_ids']);

            DB::commit();

            $redirectUrl = $waliKelas ? route('guru.wali-kelas.prestasi.index') : route('prestasi.index');

            return redirect($redirectUrl)
                ->with('success', 'Data prestasi "' . $prestasi->jenis_lomba . '" berhasil diperbarui!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui prestasi: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $waliKelas       = $this->resolveWaliKelasOrAdmin();
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();
        $prestasi        = Prestasi::with('siswas')->findOrFail($id);

        if ($waliKelas) {
            $siswaLamaIds = $prestasi->siswas->pluck('id')->toArray();
            $this->authorizeSiswaKelas($siswaLamaIds, $pengaturanAktif->pengaturan_id, $waliKelas->kelas_id);
        }

        $nama = $prestasi->jenis_lomba;
        $prestasi->delete();

        $redirectUrl = $waliKelas ? route('guru.wali-kelas.prestasi.index') : route('prestasi.index');

        return redirect($redirectUrl)
            ->with('success', 'Data prestasi "' . $nama . '" berhasil dihapus.');
    }

    private function resolveWaliKelasOrAdmin()
    {
        $user = Auth::user();
        $punyaAksesPrestasi = $user
            && method_exists($user, 'punyaAksesModul')
            && ($user->punyaAksesModul('prestasi_kehadiran') || $user->punyaAksesModul('prestasi'));

        if ($user && $user->isGuru() && !$punyaAksesPrestasi) {
            $waliKelas = $user->waliKelasAktif();
            if (!$waliKelas) {
                abort(403, 'Akses ditolak. Anda tidak terdaftar sebagai Wali Kelas aktif.');
            }
            return $waliKelas;
        }
        return null;
    }

    private function authorizeSiswaKelas(array $siswaIds, int $pengaturanId, int $kelasId): void
    {
        $validIds = AnggotaKelas::where('pengaturan_id', $pengaturanId)
            ->where('kelas_id', $kelasId)
            ->pluck('siswa_id')
            ->toArray();

        foreach ($siswaIds as $sid) {
            if (!in_array((int) $sid, $validIds, true)) {
                abort(403, 'Anda hanya dapat mengelola data prestasi siswa di kelas perwalian Anda.');
            }
        }
    }

    private function validasiInput(Request $request): array
    {
        $rules = [
            'kategori'      => ['required', Rule::in(['Individu', 'Kelompok'])],
            'jenis_lomba'   => ['required', 'string', 'max:150'],
            'penyelenggara' => ['required', 'string', 'max:150'],
            'hasil'         => ['required', 'string', 'max:50'],
            'tingkat'       => ['required', Rule::in(['Sekolah', 'Kecamatan', 'Kota/Kabupaten', 'Provinsi', 'Nasional', 'Internasional'])],
            'keterangan'    => ['nullable', 'string', 'max:500'],
            'siswa_ids'     => ['required', 'array', 'min:1'],
            'siswa_ids.*'   => ['exists:siswas,id'],
            'pengaturan_id' => ['nullable', 'exists:pengaturans,pengaturan_id'],
        ];

        if ($request->input('kategori') === 'Individu') {
            $rules['siswa_ids'][] = 'max:1';
        }

        return $request->validate($rules, [
            'kategori.required'      => 'Pilih kategori lomba (Individu atau Kelompok).',
            'jenis_lomba.required'   => 'Jenis / nama lomba wajib diisi.',
            'penyelenggara.required' => 'Penyelenggara lomba wajib diisi.',
            'hasil.required'         => 'Hasil / juara wajib dipilih.',
            'tingkat.required'       => 'Tingkat lomba wajib dipilih.',
            'siswa_ids.required'     => 'Pilih minimal satu peserta didik.',
            'siswa_ids.max'          => 'Lomba kategori Individu hanya boleh memilih 1 siswa.',
        ]);
    }
}
