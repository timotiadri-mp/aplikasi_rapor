<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PembelajaranController extends Controller
{
    public function index(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        // Filter untuk daftar hasil plotting di bawah
        $filterMapel    = $request->get('mapel_id');
        $filterAngkatan = $request->get('angkatan');
        $filterGuru     = $request->get('guru_id');

        // Data Master untuk Form
        $mapels = MataPelajaran::orderBy('kelompok', 'asc')
            ->orderBy('nama_mapel', 'asc')
            ->get();

        $kelasPerTingkat = Kelas::with('jurusan')
            ->orderBy('angkatan', 'asc')
            ->orderBy('nama_kelas', 'asc')
            ->get()
            ->groupBy('angkatan');

        $gurus = Guru::orderBy('nama_lengkap', 'asc')->get();

        // Data Hasil Plotting pada TA Aktif (dikelompokkan per Mata Pelajaran)
        $plottingPerMapel = collect();
        if ($pengaturanAktif) {
            $query = Pembelajaran::with(['mataPelajaran', 'kelas.jurusan', 'guru'])
                ->where('pengaturan_id', $pengaturanAktif->pengaturan_id);

            if ($filterMapel) {
                $query->where('mata_pelajaran_id', $filterMapel);
            }

            if ($filterGuru) {
                $query->where('guru_id', $filterGuru);
            }

            if ($filterAngkatan && in_array($filterAngkatan, ['X', 'XI', 'XII'])) {
                $query->whereHas('kelas', function ($q) use ($filterAngkatan) {
                    $q->where('angkatan', $filterAngkatan);
                });
            }

            $plottingPerMapel = $query->get()
                ->sortBy(fn($item) => ($item->kelas->angkatan ?? '') . '-' . ($item->kelas->nama_kelas ?? ''))
                ->groupBy('mata_pelajaran_id');
        }

        return view('admin.pembelajaran.index', compact(
            'pengaturanAktif',
            'mapels',
            'kelasPerTingkat',
            'gurus',
            'plottingPerMapel',
            'filterMapel',
            'filterAngkatan',
            'filterGuru'
        ));
    }

    public function store(Request $request)
    {
        $pengaturanAktif = Pengaturan::where('is_active', true)->first();

        if (!$pengaturanAktif) {
            return redirect()->back()->with('error', 'Belum ada Tahun Pelajaran yang aktif.');
        }

        $request->validate([
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajarans,id'],
            'kelas_ids'         => ['required', 'array', 'min:1'],
            'kelas_ids.*'       => ['exists:kelas,kelas_id'],
            'guru_ids'          => ['required', 'array', 'min:1'],
            'guru_ids.*'        => ['exists:gurus,id'],
        ], [
            'mata_pelajaran_id.required' => 'Silakan pilih mata pelajaran terlebih dahulu.',
            'kelas_ids.required'         => 'Pilih minimal satu kelas.',
            'guru_ids.required'          => 'Pilih minimal satu guru pengampu.',
        ]);

        DB::beginTransaction();
        try {
            $ditambahkan = 0;

            foreach ($request->kelas_ids as $kelasId) {
                foreach ($request->guru_ids as $guruId) {
                    $record = Pembelajaran::firstOrCreate([
                        'guru_id'           => $guruId,
                        'mata_pelajaran_id' => $request->mata_pelajaran_id,
                        'kelas_id'          => $kelasId,
                        'pengaturan_id'     => $pengaturanAktif->pengaturan_id,
                    ]);

                    if ($record->wasRecentlyCreated) {
                        $ditambahkan++;
                    }
                }
            }

            DB::commit();

            if ($ditambahkan > 0) {
                return redirect()->route('pembelajaran.index')
                    ->with('success', "{$ditambahkan} penugasan pembelajaran berhasil ditambahkan!");
            }

            return redirect()->route('pembelajaran.index')
                ->with('success', 'Data penugasan tersebut sudah tersimpan sebelumnya.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal menyimpan plotting: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $pembelajaran = Pembelajaran::findOrFail($id);
        $pembelajaran->delete();

        return redirect()->route('pembelajaran.index')
            ->with('success', 'Data pembelajaran berhasil dihapus.');
    }
}
