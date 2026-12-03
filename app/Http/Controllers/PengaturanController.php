<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengaturanController extends Controller
{
    public function index()
    {
        $pengaturans = Pengaturan::orderBy('tahun_ajaran', 'desc')
            ->orderBy('semester', 'asc')
            ->get();

        return view('admin.pengaturan.index', compact('pengaturans'));
    }

    public function store(Request $request)
    {
        $this->sanitizeInput($request);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester'     => ['required', Rule::in(['Ganjil', 'Genap'])],
            'jenis_rapor'  => ['required', Rule::in(['Kurikulum Merdeka', 'Kurikulum 2013'])],
            'is_active'    => ['nullable', 'boolean'],
        ], $this->pesanValidasi());

        $isActive = $request->has('is_active');

        // Jika diset aktif atau tabel masih kosong, nonaktifkan entri lain
        if ($isActive || Pengaturan::count() === 0) {
            Pengaturan::where('is_active', true)->update(['is_active' => false]);
            $validated['is_active'] = true;
        } else {
            $validated['is_active'] = false;
        }

        Pengaturan::create($validated);

        return redirect()->route('pengaturan.index')
            ->with('success', 'Data Pengaturan Akademik berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $pengaturan = Pengaturan::findOrFail($id);

        $this->sanitizeInput($request);

        $validated = $request->validate([
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester'     => ['required', Rule::in(['Ganjil', 'Genap'])],
            'jenis_rapor'  => ['required', Rule::in(['Kurikulum Merdeka', 'Kurikulum 2013'])],
            'is_active'    => ['nullable', 'boolean'],
        ], $this->pesanValidasi());

        if ($request->has('is_active')) {
            Pengaturan::where('pengaturan_id', '!=', $id)->update(['is_active' => false]);
            $validated['is_active'] = true;
        } else {
            // Jika baris ini tadinya aktif, pastikan minimal ada 1 yang aktif
            if ($pengaturan->is_active && Pengaturan::where('is_active', true)->count() <= 1) {
                $validated['is_active'] = true;
            } else {
                $validated['is_active'] = false;
            }
        }

        $pengaturan->update($validated);

        return redirect()->route('pengaturan.index')
            ->with('success', 'Pengaturan TA ' . $pengaturan->tahun_ajaran . ' berhasil diperbarui!');
    }

    public function setAktif($id)
    {
        $pengaturan = Pengaturan::findOrFail($id);

        // Matikan semua pengaturan lain
        Pengaturan::where('is_active', true)->update(['is_active' => false]);

        // Aktifkan baris yang dipilih
        $pengaturan->update(['is_active' => true]);

        return redirect()->back()
            ->with('success', 'Tahun Pelajaran ' . $pengaturan->tahun_ajaran . ' (' . $pengaturan->semester . ') berhasil diaktifkan!');
    }

    public function destroy($id)
    {
        $pengaturan = Pengaturan::findOrFail($id);

        if ($pengaturan->is_active) {
            return redirect()->route('pengaturan.index')
                ->with('error', 'Tidak bisa menghapus pengaturan yang sedang aktif! Aktifkan pengaturan lain terlebih dahulu.');
        }

        $tahun = $pengaturan->tahun_ajaran . ' ' . $pengaturan->semester;
        $pengaturan->delete();

        return redirect()->route('pengaturan.index')
            ->with('success', 'Pengaturan ' . $tahun . ' berhasil dihapus!');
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

    private function pesanValidasi(): array
    {
        return [
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex'    => 'Format Tahun Ajaran harus YYYY/YYYY (contoh: 2026/2027).',
            'semester.required'     => 'Semester wajib dipilih.',
            'jenis_rapor.required'  => 'Jenis rapor wajib dipilih.',
        ];
    }
}