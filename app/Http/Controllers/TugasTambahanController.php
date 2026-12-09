<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\TugasTambahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TugasTambahanController extends Controller
{
    public function index()
    {
        $daftarTugas = TugasTambahan::with('gurus')
            ->orderBy('nama_tugas', 'asc')
            ->get();

        $daftarGuru  = Guru::orderBy('nama_lengkap', 'asc')->get();
        $daftarModul = TugasTambahan::daftarModulTersedia();

        return view('admin.tugas_tambahan.index', compact(
            'daftarTugas',
            'daftarGuru',
            'daftarModul'
        ));
    }

    public function store(Request $request)
    {
        $validModulKeys = array_keys(TugasTambahan::daftarModulTersedia());

        $validated = $request->validate([
            'nama_tugas'        => ['required', 'string', 'max:150'],
            'kode_tugas'        => ['nullable', 'string', 'max:50'],
            'hak_akses_modul'   => ['nullable', 'array'],
            'hak_akses_modul.*' => ['in:' . implode(',', $validModulKeys)],
            'guru_ids'          => ['nullable', 'array'],
            'guru_ids.*'        => ['exists:gurus,id'],
            'keterangan'        => ['nullable', 'string', 'max:500'],
        ], [
            'nama_tugas.required' => 'Nama tugas tambahan wajib diisi.',
        ]);

        DB::transaction(function () use ($validated) {
            $tugas = TugasTambahan::create([
                'nama_tugas'      => trim($validated['nama_tugas']),
                'kode_tugas'      => !empty($validated['kode_tugas']) ? strtoupper(trim($validated['kode_tugas'])) : null,
                'hak_akses_modul' => array_values(array_unique($validated['hak_akses_modul'] ?? [])),
                'keterangan'      => $validated['keterangan'] ?? null,
                'is_active'       => true,
            ]);

            $guruIds = array_values(array_unique($validated['guru_ids'] ?? []));
            $tugas->gurus()->sync($guruIds);

            // Perbarui kolom tugas_tambahan pada tabel gurus
            foreach (Guru::whereIn('id', $guruIds)->get() as $guru) {
                $guru->syncTugasTambahan($guru->tugasTambahans()->pluck('tugas_tambahans.id')->toArray());
            }
        });

        return redirect()->route('tugas-tambahan.index')
            ->with('success', 'Tugas tambahan berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $tugas          = TugasTambahan::with('gurus')->findOrFail($id);
        $validModulKeys = array_keys(TugasTambahan::daftarModulTersedia());

        $validated = $request->validate([
            'nama_tugas'        => ['required', 'string', 'max:150'],
            'kode_tugas'        => ['nullable', 'string', 'max:50'],
            'hak_akses_modul'   => ['nullable', 'array'],
            'hak_akses_modul.*' => ['in:' . implode(',', $validModulKeys)],
            'guru_ids'          => ['nullable', 'array'],
            'guru_ids.*'        => ['exists:gurus,id'],
            'keterangan'        => ['nullable', 'string', 'max:500'],
            'is_active'         => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($tugas, $validated, $request) {
            $guruLamaIds = $tugas->gurus->pluck('id')->toArray();

            $tugas->update([
                'nama_tugas'      => trim($validated['nama_tugas']),
                'kode_tugas'      => !empty($validated['kode_tugas']) ? strtoupper(trim($validated['kode_tugas'])) : null,
                'hak_akses_modul' => array_values(array_unique($validated['hak_akses_modul'] ?? [])),
                'keterangan'      => $validated['keterangan'] ?? null,
                'is_active'       => $request->boolean('is_active', true),
            ]);

            $guruBaruIds = array_values(array_unique($validated['guru_ids'] ?? []));
            $tugas->gurus()->sync($guruBaruIds);

            $semuaTerdampak = array_unique(array_merge($guruLamaIds, $guruBaruIds));
            foreach (Guru::whereIn('id', $semuaTerdampak)->get() as $guru) {
                $guru->syncTugasTambahan($guru->tugasTambahans()->pluck('tugas_tambahans.id')->toArray());
            }
        });

        return redirect()->route('tugas-tambahan.index')
            ->with('success', 'Data tugas tambahan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $tugas       = TugasTambahan::with('gurus')->findOrFail($id);
        $guruTerdampak = $tugas->gurus->pluck('id')->toArray();

        DB::transaction(function () use ($tugas, $guruTerdampak) {
            $tugas->gurus()->detach();
            $tugas->delete();

            foreach (Guru::whereIn('id', $guruTerdampak)->get() as $guru) {
                $guru->syncTugasTambahan($guru->tugasTambahans()->pluck('tugas_tambahans.id')->toArray());
            }
        });

        return redirect()->route('tugas-tambahan.index')
            ->with('success', 'Tugas tambahan berhasil dihapus.');
    }
}