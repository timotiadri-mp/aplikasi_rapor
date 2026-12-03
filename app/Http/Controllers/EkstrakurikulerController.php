<?php

namespace App\Http\Controllers;

use App\Models\Ekstrakurikuler;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EkstrakurikulerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search');

        $ekstrakurikulers = Ekstrakurikuler::when($search, function ($query, $search) {
                $query->where('kode_ekstra', 'like', "%{$search}%")
                      ->orWhere('nama_ekstra', 'like', "%{$search}%");
            })
            ->orderBy('kode_ekstra', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('admin.ekstrakurikuler.index', compact('ekstrakurikulers', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode_ekstra' => ['required', 'string', 'max:30', 'unique:ekstrakurikulers,kode_ekstra'],
            'nama_ekstra' => ['required', 'string', 'max:150'],
        ], [
            'kode_ekstra.required' => 'Kode ekstrakurikuler wajib diisi.',
            'kode_ekstra.unique'   => 'Kode ekstrakurikuler sudah terdaftar.',
            'nama_ekstra.required' => 'Nama ekstrakurikuler wajib diisi.',
        ]);

        Ekstrakurikuler::create([
            'kode_ekstra' => strtoupper(trim(strip_tags($validated['kode_ekstra']))),
            'nama_ekstra' => trim(strip_tags($validated['nama_ekstra'])),
        ]);

        return redirect()->route('ekstrakurikuler.index')
            ->with('success', 'Data ekstrakurikuler berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $ekstra = Ekstrakurikuler::findOrFail($id);

        $validated = $request->validate([
            'kode_ekstra' => [
                'required', 'string', 'max:30',
                Rule::unique('ekstrakurikulers', 'kode_ekstra')->ignore($ekstra->id),
            ],
            'nama_ekstra' => ['required', 'string', 'max:150'],
        ], [
            'kode_ekstra.required' => 'Kode ekstrakurikuler wajib diisi.',
            'kode_ekstra.unique'   => 'Kode ekstrakurikuler sudah digunakan.',
            'nama_ekstra.required' => 'Nama ekstrakurikuler wajib diisi.',
        ]);

        $ekstra->update([
            'kode_ekstra' => strtoupper(trim(strip_tags($validated['kode_ekstra']))),
            'nama_ekstra' => trim(strip_tags($validated['nama_ekstra'])),
        ]);

        return redirect()->route('ekstrakurikuler.index')
            ->with('success', 'Data ekstrakurikuler berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $ekstra = Ekstrakurikuler::findOrFail($id);
        $nama   = $ekstra->nama_ekstra;
        $ekstra->delete();

        return redirect()->route('ekstrakurikuler.index')
            ->with('success', 'Ekstrakurikuler "' . $nama . '" berhasil dihapus.');
    }
}