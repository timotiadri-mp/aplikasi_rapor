<?php

namespace App\Http\Controllers;

use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataPelajaranController extends Controller
{
    public function index(Request $request)
    {
        $perPage  = $request->get('perPage', 10);
        $search   = $request->get('search');
        $kelompok = $request->get('kelompok');

        // Server-side sorting
        $sortBy  = $request->get('sort_by', 'kelompok');
        $sortDir = $request->get('sort_dir', 'asc');

        $allowedSorts = ['kode_mapel', 'nama_mapel', 'kelompok'];
        if (!in_array($sortBy, $allowedSorts)) $sortBy = 'kelompok';
        if (!in_array($sortDir, ['asc', 'desc'])) $sortDir = 'asc';

        $query = MataPelajaran::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_mapel', 'like', "%{$search}%")
                    ->orWhere('nama_mapel', 'like', "%{$search}%");
            });
        }

        if ($kelompok && in_array($kelompok, ['Umum', 'Kejuruan', 'Muatan Lokal', 'Pilihan', 'Seni Budaya'])) {
            $query->where('kelompok', $kelompok);
        }

        $mapels = $query->orderBy($sortBy, $sortDir)
            ->orderBy('nama_mapel', 'asc')
            ->paginate($perPage)
            ->withQueryString();

        $statistik = [
            'total'    => MataPelajaran::count(),
            'umum'     => MataPelajaran::where('kelompok', 'Umum')->count(),
            'kejuruan' => MataPelajaran::where('kelompok', 'Kejuruan')->count(),
            'lainnya'  => MataPelajaran::whereIn('kelompok', ['Pilihan'])->count(),
        ];

        return view('admin.mata_pelajaran.index', compact(
            'mapels',
            'perPage',
            'search',
            'kelompok',
            'sortBy',
            'sortDir',
            'statistik'
        ));
    }

    public function store(Request $request)
    {
        $this->sanitizeInput($request);

        $validated = $request->validate([
            'kode_mapel' => ['required', 'string', 'max:20', 'unique:mata_pelajarans,kode_mapel'],
            'nama_mapel' => ['required', 'string', 'min:3', 'max:150'],
            'agama'      => ['nullable', Rule::in(['Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'])],
            'kelompok'   => ['required', Rule::in(['Umum', 'Kejuruan', 'Muatan Lokal', 'Pilihan', 'Seni Budaya'])],
        ], $this->pesanValidasi());

        // Pastikan kode mapel selalu huruf kapital
        $validated['kode_mapel'] = strtoupper($validated['kode_mapel']);

        MataPelajaran::create($validated);

        return redirect()->route('mata-pelajaran.index')
            ->with('success', 'Mata pelajaran ' . $validated['nama_mapel'] . ' berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $mapel = MataPelajaran::findOrFail($id);

        $this->sanitizeInput($request);

        $validated = $request->validate([
            'kode_mapel' => [
                'required',
                'string',
                'max:20',
                Rule::unique('mata_pelajarans', 'kode_mapel')->ignore($mapel->id)
            ],
            'nama_mapel' => ['required', 'string', 'min:3', 'max:150'],
            'agama'      => ['nullable', Rule::in(['Islam', 'Protestan', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'])],
            'kelompok'   => ['required', Rule::in(['Umum', 'Kejuruan', 'Muatan Lokal', 'Pilihan', 'Seni Budaya'])],
        ], $this->pesanValidasi());

        $validated['kode_mapel'] = strtoupper($validated['kode_mapel']);

        $mapel->update($validated);

        return redirect()->route('mata-pelajaran.index')
            ->with('success', 'Mata pelajaran ' . $mapel->nama_mapel . ' berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $nama  = $mapel->nama_mapel;
        $mapel->delete();

        return redirect()->route('mata-pelajaran.index')
            ->with('success', 'Mata pelajaran ' . $nama . ' berhasil dihapus!');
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
            'kode_mapel.required' => 'Kode/singkatan mata pelajaran wajib diisi.',
            'kode_mapel.max'      => 'Kode mata pelajaran maksimal 20 karakter.',
            'kode_mapel.unique'   => 'Kode mata pelajaran tersebut sudah digunakan.',
            'nama_mapel.required' => 'Nama mata pelajaran wajib diisi.',
            'nama_mapel.min'      => 'Nama mata pelajaran minimal 3 karakter.',
            'kelompok.required'   => 'Kelompok mata pelajaran wajib dipilih.',
            'kelompok.in'         => 'Pilihan kelompok mata pelajaran tidak valid.',
        ];
    }
}
