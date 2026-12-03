<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use App\Models\MapelAngkatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MapelAngkatanController extends Controller
{
    public function index(Request $request)
    {
        $angkatan = $request->get('angkatan', 'X');
        if (!in_array($angkatan, ['X', 'XI', 'XII'])) {
            $angkatan = 'X';
        }

        // Ambil semua mapel lalu kelompokkan berdasarkan kolom 'kelompok'
        $mapelPerKelompok = MataPelajaran::orderBy('kelompok', 'asc')
            ->orderBy('nama_mapel', 'asc')
            ->get()
            ->groupBy('kelompok');

        // Ambil ID mapel yang sudah terpilih untuk angkatan yang sedang dibuka
        $terpilih = MapelAngkatan::where('angkatan', $angkatan)
            ->pluck('mata_pelajaran_id')
            ->toArray();

        // Hitung jumlah mapel di masing-masing tingkat untuk badge tab
        $jumlahPerTingkat = [
            'X'   => MapelAngkatan::where('angkatan', 'X')->count(),
            'XI'  => MapelAngkatan::where('angkatan', 'XI')->count(),
            'XII' => MapelAngkatan::where('angkatan', 'XII')->count(),
        ];

        return view('admin.mapel_angkatan.index', compact(
            'angkatan',
            'mapelPerKelompok',
            'terpilih',
            'jumlahPerTingkat'
        ));
    }

    public function sync(Request $request)
    {
        $request->validate([
            'angkatan'    => ['required', Rule::in(['X', 'XI', 'XII'])],
            'mapel_ids'   => ['nullable', 'array'],
            'mapel_ids.*' => ['exists:mata_pelajarans,id'],
        ]);

        $angkatan = $request->angkatan;
        $mapelIds = $request->mapel_ids ?? [];

        DB::beginTransaction();
        try {
            // Hapus mapel yang tidak lagi dicentang pada angkatan ini
            MapelAngkatan::where('angkatan', $angkatan)
                ->whereNotIn('mata_pelajaran_id', $mapelIds)
                ->delete();

            // Tambahkan mapel yang baru dicentang
            foreach ($mapelIds as $mapelId) {
                MapelAngkatan::firstOrCreate([
                    'angkatan'          => $angkatan,
                    'mata_pelajaran_id' => $mapelId,
                ]);
            }

            DB::commit();
            return redirect()->route('mapel-angkatan.index', ['angkatan' => $angkatan])
                ->with('success', 'Pengaturan ' . count($mapelIds) . ' mata pelajaran untuk Kelas ' . $angkatan . ' berhasil disimpan!');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal menyimpan pengaturan mapel: ' . $e->getMessage());
        }
    }
}