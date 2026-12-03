<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use App\Models\Pengaturan;
use App\Models\PengaturanMapelTingkat;
use App\Models\PengaturanRapor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PengaturanRaporController extends Controller
{
    public function index()
    {
        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();

        $pengaturanRapor = PengaturanRapor::firstOrCreate(
            ['pengaturan_id' => $pengaturan->pengaturan_id],
            [
                'ukuran_kertas' => 'A4',
                'tempat_rapor'  => 'Denpasar',
                'tanggal_rapor' => now()->toDateString(),
                'nama_kapital'  => false,
            ]
        );

        $urutanKelompok = function (?string $kelompok): int {
            $k = strtolower(trim((string) $kelompok));
            if (str_contains($k, 'umum')) return 1;
            if (str_contains($k, 'kejuruan')) return 2;
            if (str_contains($k, 'pilihan')) return 3;
            if (str_contains($k, 'muatan lokal') || str_contains($k, 'mulok')) return 4;
            return 99;
        };

        $semuaMapel  = MataPelajaran::orderBy('kode_mapel', 'asc')->get();
        $settingAll  = PengaturanMapelTingkat::all()->groupBy('tingkat');
        $tingkatList = ['X', 'XI', 'XII'];

        $mapelPerTingkat = [];

        foreach ($tingkatList as $tingkat) {
            $settingTingkat = ($settingAll->get($tingkat) ?? collect())->keyBy('mata_pelajaran_id');

            $mapped = $semuaMapel->map(function ($mp) use ($settingTingkat) {
                $cfg = $settingTingkat->get($mp->id);
                $item = clone $mp;
                $item->no_urut_tingkat   = $cfg ? $cfg->no_urut : ($mp->no_urut ?? 99);
                $item->is_active_tingkat = $cfg ? (bool) $cfg->is_active : true;
                return $item;
            })
            ->sortBy(fn($mp) => sprintf('%02d-%04d-%s', $urutanKelompok($mp->kelompok), $mp->no_urut_tingkat, $mp->kode_mapel))
            ->values();

            $mapelPerTingkat[$tingkat] = $mapped->groupBy(fn($mp) => $mp->kelompok ?: 'Lainnya');
        }

        return view('admin.pengaturan_rapor.index', compact(
            'pengaturan',
            'pengaturanRapor',
            'tingkatList',
            'mapelPerTingkat'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'ukuran_kertas'                    => ['required', 'in:A4,F4'],
            'tempat_rapor'                     => ['required', 'string', 'max:100'],
            'tanggal_rapor'                    => ['required', 'date'],
            'nama_kapital'                     => ['nullable', 'boolean'],
            'pengaturan_mapel'                 => ['nullable', 'array'],
            'pengaturan_mapel.*'               => ['nullable', 'array'],
            'pengaturan_mapel.*.*.no_urut'     => ['nullable', 'integer', 'min:1', 'max:999'],
            'pengaturan_mapel.*.*.is_active'   => ['nullable', 'boolean'],
        ], [
            'ukuran_kertas.required' => 'Ukuran kertas wajib dipilih.',
            'ukuran_kertas.in'       => 'Ukuran kertas harus A4 atau F4.',
            'tempat_rapor.required'  => 'Tempat pembagian rapor wajib diisi.',
            'tanggal_rapor.required' => 'Tanggal pembagian rapor wajib diisi.',
        ]);

        $pengaturan = Pengaturan::where('is_active', true)->firstOrFail();

        DB::transaction(function () use ($request, $validated, $pengaturan) {
            // 1. Simpan Pengaturan Rapor
            PengaturanRapor::updateOrCreate(
                ['pengaturan_id' => $pengaturan->pengaturan_id],
                [
                    'ukuran_kertas' => $validated['ukuran_kertas'],
                    'tempat_rapor'  => $validated['tempat_rapor'],
                    'tanggal_rapor' => $validated['tanggal_rapor'],
                    'nama_kapital'  => $request->boolean('nama_kapital'),
                ]
            );

            // 2. Simpan Urutan & Status Aktif Mapel per Tingkat (X, XI, XII)
            $semuaMapelIds = MataPelajaran::pluck('id');

            foreach (['X', 'XI', 'XII'] as $tingkat) {
                foreach ($semuaMapelIds as $mapelId) {
                    $noUrut   = $request->input("pengaturan_mapel.{$tingkat}.{$mapelId}.no_urut", 99);
                    $isActive = $request->boolean("pengaturan_mapel.{$tingkat}.{$mapelId}.is_active");

                    PengaturanMapelTingkat::updateOrCreate(
                        [
                            'tingkat'           => $tingkat,
                            'mata_pelajaran_id' => $mapelId,
                        ],
                        [
                            'no_urut'   => is_numeric($noUrut) ? (int) $noUrut : 99,
                            'is_active' => $isActive,
                        ]
                    );
                }
            }
        });

        return back()->with('success', 'Pengaturan rapor dan mata pelajaran per tingkat berhasil disimpan.');
    }
}