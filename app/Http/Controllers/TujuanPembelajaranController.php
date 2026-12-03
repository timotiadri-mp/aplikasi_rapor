<?php

namespace App\Http\Controllers;

use App\Exports\TemplateTpExport;
use App\Imports\TujuanPembelajaranImport;
use App\Models\Guru;
use App\Models\KelasPilihan;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use App\Models\TujuanPembelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class TujuanPembelajaranController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return view('admin.tujuan_pembelajaran.index', [
                'pengaturanAktif' => null,
                'daftarPilihan'   => collect(),
                'selected'        => null,
                'daftarTp'        => collect(),
            ]);
        }

        $user         = Auth::user();
        $pengaturanId = $pengaturanAktif->pengaturan_id;

        // 1. Ambil plotting Mapel Reguler
        $queryReguler = Pembelajaran::with(['guru', 'mataPelajaran', 'kelas'])
            ->where('pengaturan_id', $pengaturanId);

        // 2. Ambil plotting Mapel Pilihan
        $queryPilihan = KelasPilihan::with(['guru', 'mataPelajaran'])
            ->where('pengaturan_id', $pengaturanId);

        // Jika login sebagai Guru, filter hanya milik guru tersebut
        if ($user && $user->isGuru()) {
            $guruIdLogin = $user->guru_id ?? 0;
            $queryReguler->where('guru_id', $guruIdLogin);
            $queryPilihan->where('guru_id', $guruIdLogin);
        }

        $pilihanReguler = $queryReguler->get()->map(function ($item) {
            $angkatan = $item->kelas->angkatan ?? 'X';
            return [
                'key'        => $item->guru_id . '_' . $item->mata_pelajaran_id . '_' . $angkatan,
                'guru_id'    => $item->guru_id,
                'mapel_id'   => $item->mata_pelajaran_id,
                'angkatan'   => $angkatan,
                'nama_guru'  => $item->guru->nama_lengkap ?? '-',
                'kode_mapel' => $item->mataPelajaran->kode_mapel ?? '-',
                'nama_mapel' => $item->mataPelajaran->nama_mapel ?? '-',
            ];
        });

        $pilihanMapelPilihan = $queryPilihan->get()->map(function ($item) {
            $angkatan   = $item->angkatan ?? 'XI';
            $namaInduk  = $item->mataPelajaran->nama_mapel ?? 'Mata Pelajaran Pilihan';
            $namaSpesifik = !empty($item->nama_mapel_pilihan)
                ? "{$namaInduk} ({$item->nama_mapel_pilihan})"
                : $namaInduk;

            return [
                'key'        => $item->guru_id . '_' . $item->mata_pelajaran_id . '_' . $angkatan,
                'guru_id'    => $item->guru_id,
                'mapel_id'   => $item->mata_pelajaran_id,
                'angkatan'   => $angkatan,
                'nama_guru'  => $item->guru->nama_lengkap ?? '-',
                'kode_mapel' => $item->mataPelajaran->kode_mapel ?? 'MPP',
                'nama_mapel' => $namaSpesifik,
            ];
        });

        $daftarPilihan = $pilihanReguler
            ->concat($pilihanMapelPilihan)
            ->unique('key')
            ->sortBy(fn($x) => $x['nama_guru'] . '-' . $x['nama_mapel'] . '-' . $x['angkatan'])
            ->values();

        // Tangkap pilihan dari query string (otomatis pilih jika guru hanya mengampu 1 mapel/tingkat)
        $selectedKey = $request->get('pilihan');
        if (!$selectedKey && $user && $user->isGuru() && $daftarPilihan->count() === 1) {
            $selectedKey = $daftarPilihan->first()['key'];
        }

        $selected = null;
        $daftarTp = collect();

        if ($selectedKey && substr_count($selectedKey, '_') === 2) {
            [$guruId, $mapelId, $angkatan] = explode('_', $selectedKey);

            $this->authorizeGuruAccess((int) $guruId, (int) $mapelId, $angkatan, $pengaturanId);

            $guru  = Guru::find($guruId);
            $mapel = MataPelajaran::find($mapelId);

            if ($guru && $mapel && in_array($angkatan, ['X', 'XI', 'XII'])) {
                $selected = [
                    'key'      => $selectedKey,
                    'guru'     => $guru,
                    'mapel'    => $mapel,
                    'angkatan' => $angkatan,
                ];

                $daftarTp = TujuanPembelajaran::where('pengaturan_id', $pengaturanId)
                    ->where('guru_id', $guru->id)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->where('angkatan', $angkatan)
                    ->orderBy('urutan', 'asc')
                    ->get();
            }
        }

        return view('admin.tujuan_pembelajaran.index', compact(
            'pengaturanAktif',
            'daftarPilihan',
            'selected',
            'daftarTp'
        ));
    }

    // Simpan / Sinkronisasi seluruh baris TP sekaligus
    public function sync(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'guru_id'             => ['required', 'exists:gurus,id'],
            'mata_pelajaran_id'   => ['required', 'exists:mata_pelajarans,id'],
            'angkatan'            => ['required', Rule::in(['X', 'XI', 'XII'])],
            'tp'                  => ['nullable', 'array'],
            'tp.*.id'             => ['nullable', 'integer'],
            'tp.*.kode_tp'        => ['required', 'string', 'max:20'],
            'tp.*.lingkup_materi' => ['nullable', 'string', 'max:150'],
            'tp.*.deskripsi_tp'   => ['required', 'string'],
        ], [
            'tp.*.kode_tp.required'      => 'Kode TP tidak boleh kosong.',
            'tp.*.deskripsi_tp.required' => 'Deskripsi tujuan pembelajaran wajib diisi.',
        ]);

        $this->authorizeGuruAccess(
            (int) $request->guru_id,
            (int) $request->mata_pelajaran_id,
            $request->angkatan,
            $pengaturanAktif->pengaturan_id
        );

        $pilihanKey = $request->guru_id . '_' . $request->mata_pelajaran_id . '_' . $request->angkatan;
        $rows       = $request->input('tp', []);

        DB::beginTransaction();
        try {
            $keptIds = [];
            $urutan  = 1;

            foreach ($rows as $row) {
                $deskripsi = trim(strip_tags($row['deskripsi_tp']));
                if ($deskripsi === '') {
                    continue;
                }

                $data = [
                    'pengaturan_id'     => $pengaturanAktif->pengaturan_id,
                    'guru_id'           => $request->guru_id,
                    'mata_pelajaran_id' => $request->mata_pelajaran_id,
                    'angkatan'          => $request->angkatan,
                    'kode_tp'           => trim(strip_tags($row['kode_tp'])),
                    'lingkup_materi'    => !empty($row['lingkup_materi']) ? trim(strip_tags($row['lingkup_materi'])) : null,
                    'deskripsi_tp'      => $deskripsi,
                    'urutan'            => $urutan++,
                ];

                if (!empty($row['id'])) {
                    $existing = TujuanPembelajaran::where('id', $row['id'])
                        ->where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                        ->where('guru_id', $request->guru_id)
                        ->first();
                    if ($existing) {
                        $existing->update($data);
                        $keptIds[] = $existing->id;
                        continue;
                    }
                }

                $created   = TujuanPembelajaran::create($data);
                $keptIds[] = $created->id;
            }

            // Hapus baris TP yang dihapus user di form
            TujuanPembelajaran::where('pengaturan_id', $pengaturanAktif->pengaturan_id)
                ->where('guru_id', $request->guru_id)
                ->where('mata_pelajaran_id', $request->mata_pelajaran_id)
                ->where('angkatan', $request->angkatan)
                ->whereNotIn('id', $keptIds)
                ->delete();

            DB::commit();
            return redirect()->route('tujuan-pembelajaran.index', ['pilihan' => $pilihanKey])
                ->with('success', count($keptIds) . ' Tujuan Pembelajaran berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan TP: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new TemplateTpExport, 'Template_Tujuan_Pembelajaran.xlsx');
    }

    public function importExcel(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->firstOrFail();

        $request->validate([
            'guru_id'           => ['required', 'exists:gurus,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajarans,id'],
            'angkatan'          => ['required', Rule::in(['X', 'XI', 'XII'])],
            'file_excel'        => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $this->authorizeGuruAccess(
            (int) $request->guru_id,
            (int) $request->mata_pelajaran_id,
            $request->angkatan,
            $pengaturanAktif->pengaturan_id
        );

        $pilihanKey = $request->guru_id . '_' . $request->mata_pelajaran_id . '_' . $request->angkatan;

        try {
            Excel::import(
                new TujuanPembelajaranImport(
                    $pengaturanAktif->pengaturan_id,
                    (int) $request->guru_id,
                    (int) $request->mata_pelajaran_id,
                    $request->angkatan
                ),
                $request->file('file_excel')
            );

            return redirect()->route('tujuan-pembelajaran.index', ['pilihan' => $pilihanKey])
                ->with('success', 'Tujuan Pembelajaran berhasil diimpor dari Excel!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor TP: ' . $e->getMessage());
        }
    }

    /**
     * Memastikan Guru hanya mengelola TP untuk mapel & tingkat yang benar-benar diampunya
     */
    private function authorizeGuruAccess(int $guruId, int $mapelId, string $angkatan, int $pengaturanId): void
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            return;
        }

        if ((int) $user->guru_id !== $guruId) {
            abort(403, 'Anda tidak memiliki hak akses ke Tujuan Pembelajaran guru lain.');
        }

        $diampuReguler = Pembelajaran::where('pengaturan_id', $pengaturanId)
            ->where('guru_id', $guruId)
            ->where('mata_pelajaran_id', $mapelId)
            ->whereHas('kelas', fn($q) => $q->where('angkatan', $angkatan))
            ->exists();

        $diampuPilihan = KelasPilihan::where('pengaturan_id', $pengaturanId)
            ->where('guru_id', $guruId)
            ->where('mata_pelajaran_id', $mapelId)
            ->where('angkatan', $angkatan)
            ->exists();

        if (!$diampuReguler && !$diampuPilihan) {
            abort(403, 'Mata pelajaran atau tingkat kelas tersebut tidak termasuk dalam tugas mengajar Anda.');
        }
    }
}