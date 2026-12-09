<?php

namespace App\Http\Controllers;

use App\Exports\GuruExport;
use App\Exports\TemplateGuruExport;
use App\Imports\GuruImport;
use App\Models\Guru;
use App\Models\TugasTambahan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class GuruController extends Controller
{
    public function downloadTemplate()
    {
        return Excel::download(new TemplateGuruExport, 'Template_Import_Guru.xlsx');
    }

    public function importExcel(Request $request)
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel terlebih dahulu.',
            'file_excel.mimes'    => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file_excel.max'      => 'Ukuran file maksimal 5MB.',
        ]);

        try {
            Excel::import(new GuruImport, $request->file('file_excel'));

            // Otomatis buatkan akun login di tabel users untuk guru hasil impor yang belum punya akun
            $akunBaru       = 0;
            $gurusTanpaAkun = Guru::whereNotIn('id', function ($q) {
                $q->select('guru_id')->from('users')->whereNotNull('guru_id');
            })->get();

            foreach ($gurusTanpaAkun as $guru) {
                if ($this->buatAkunUserUntukGuru($guru)) {
                    $akunBaru++;
                }
            }

            $infoImport = $akunBaru > 0
                ? " ({$akunBaru} akun login guru otomatis dibuat dengan password default: guru123)"
                : '';

            return redirect()->route('guru.index')
                ->with('success', 'Data Guru berhasil diimpor & diperbarui!' . $infoImport);
        } catch (\Exception $e) {
            return redirect()->route('guru.index')
                ->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $perPage = $request->get('perPage', 10);
        $search  = $request->get('search');
        $status  = $request->get('status');

        $sortBy  = $request->get('sort_by', 'nama_lengkap');
        $sortDir = $request->get('sort_dir', 'asc');

        $allowedSorts = ['nip', 'nama_lengkap', 'tanggal_lahir', 'status_guru'];
        if (!in_array($sortBy, $allowedSorts)) {
            $sortBy = 'nama_lengkap';
        }
        if (!in_array($sortDir, ['asc', 'desc'])) {
            $sortDir = 'asc';
        }

        $query = Guru::with(['user', 'tugasTambahans']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('tugas_tambahan', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('no_telp', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('username', 'like', "%{$search}%");
                    });
            });
        }

        if ($status && in_array($status, ['Honor', 'Kontrak', 'Tetap'])) {
            $query->where('status_guru', $status);
        }

        $gurus = $query->orderBy($sortBy, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        $daftarTugasTambahan = TugasTambahan::where('is_active', true)
            ->orderBy('nama_tugas', 'asc')
            ->get();

        $statistik = [
            'total'   => Guru::count(),
            'tetap'   => Guru::where('status_guru', 'Tetap')->count(),
            'kontrak' => Guru::where('status_guru', 'Kontrak')->count(),
            'honor'   => Guru::where('status_guru', 'Honor')->count(),
        ];

        return view('admin.guru.index', compact(
            'gurus',
            'daftarTugasTambahan',
            'perPage',
            'search',
            'status',
            'sortBy',
            'sortDir',
            'statistik'
        ));
    }

    public function store(Request $request)
    {
        $this->sanitizeInput($request);

        $validated = $request->validate([
            'nip'                  => ['nullable', 'string', 'max:30', 'unique:gurus,nip'],
            'nama_lengkap'         => ['required', 'string', 'min:3', 'max:150'],
            'jenis_kelamin'        => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir'        => ['required', 'date'],
            'alamat'               => ['nullable', 'string', 'max:500'],
            'no_telp'              => ['nullable', 'string', 'max:20'],
            'email'                => ['nullable', 'email', 'max:100', 'unique:gurus,email'],
            'status_guru'          => ['required', Rule::in(['Honor', 'Kontrak', 'Tetap'])],
            'tugas_tambahan_ids'   => ['nullable', 'array'],
            'tugas_tambahan_ids.*' => ['exists:tugas_tambahans,id'],
        ], $this->pesanValidasi());

        // Ubah string kosong menjadi null agar tidak bentrok unique
        $validated['nip']   = $validated['nip'] ?: null;
        $validated['email'] = $validated['email'] ?: null;
        unset($validated['tugas_tambahan_ids']);

        DB::beginTransaction();
        try {
            $guru = Guru::create($validated);
            $guru->syncTugasTambahan($request->input('tugas_tambahan_ids', []));

            $akun = $this->buatAkunUserUntukGuru($guru);

            DB::commit();

            $infoAkun = $akun
                ? " (Akun Login — Username: {$akun['username']}, Password: {$akun['password']})"
                : '';

            return redirect()->route('guru.index')
                ->with('success', 'Data guru ' . $guru->nama_lengkap . ' berhasil ditambahkan!' . $infoAkun);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('guru.index')
                ->with('error', 'Gagal menambahkan data guru: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $guru = Guru::findOrFail($id);

        $this->sanitizeInput($request);

        $validated = $request->validate([
            'nip'                  => ['nullable', 'string', 'max:30', Rule::unique('gurus', 'nip')->ignore($guru->id)],
            'nama_lengkap'         => ['required', 'string', 'min:3', 'max:150'],
            'jenis_kelamin'        => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir'        => ['required', 'date'],
            'alamat'               => ['nullable', 'string', 'max:500'],
            'no_telp'              => ['nullable', 'string', 'max:20'],
            'email'                => ['nullable', 'email', 'max:100', Rule::unique('gurus', 'email')->ignore($guru->id)],
            'status_guru'          => ['required', Rule::in(['Honor', 'Kontrak', 'Tetap'])],
            'tugas_tambahan_ids'   => ['nullable', 'array'],
            'tugas_tambahan_ids.*' => ['exists:tugas_tambahans,id'],
        ], $this->pesanValidasi());

        $validated['nip']   = $validated['nip'] ?: null;
        $validated['email'] = $validated['email'] ?: null;
        unset($validated['tugas_tambahan_ids']);

        DB::beginTransaction();
        try {
            $guru->update($validated);
            $guru->syncTugasTambahan($request->input('tugas_tambahan_ids', []));

            $user = User::where('guru_id', $guru->id)->first();
            if ($user) {
                $updateUser = ['name' => $guru->nama_lengkap];
                if (!empty($guru->email) && !User::where('email', $guru->email)->where('id', '!=', $user->id)->exists()) {
                    $updateUser['email'] = $guru->email;
                }
                $user->update($updateUser);

                DB::commit();
                return redirect()->route('guru.index')
                    ->with('success', 'Data guru ' . $guru->nama_lengkap . ' berhasil diperbarui!');
            }

            // Jika guru belum memiliki akun di tabel users, buatkan otomatis
            $akun = $this->buatAkunUserUntukGuru($guru);
            DB::commit();

            $infoAkun = $akun
                ? " (Akun Login dibuat — Username: {$akun['username']}, Password: {$akun['password']})"
                : '';

            return redirect()->route('guru.index')
                ->with('success', 'Data guru ' . $guru->nama_lengkap . ' berhasil diperbarui!' . $infoAkun);
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('guru.index')
                ->with('error', 'Gagal memperbarui data guru: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $guru = Guru::findOrFail($id);
        $nama = $guru->nama_lengkap;

        DB::transaction(function () use ($guru) {
            $guru->tugasTambahans()->detach();
            User::where('guru_id', $guru->id)->delete();
            $guru->delete();
        });

        return redirect()->route('guru.index')
            ->with('success', 'Data guru ' . $nama . ' beserta akun loginnya berhasil dihapus!');
    }

    private function buatAkunUserUntukGuru(Guru $guru): ?array
    {
        // Lewati jika sudah terhubung ke tabel users
        if (User::where('guru_id', $guru->id)->exists()) {
            return null;
        }

        // Hubungkan jika sudah ada akun guru dengan email yang sama namun guru_id masih kosong
        if (!empty($guru->email)) {
            $existingByEmail = User::where('email', $guru->email)->first();
            if ($existingByEmail) {
                if ($existingByEmail->role === 'guru' && empty($existingByEmail->guru_id)) {
                    $existingByEmail->update([
                        'name'    => $guru->nama_lengkap,
                        'guru_id' => $guru->id,
                    ]);
                }
                return null;
            }
        }

        // 1. Susun username unik (prioritas NIP, jika kosong gunakan nama tanpa gelar)
        $baseUsername = '';
        if (!empty($guru->nip)) {
            $baseUsername = preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $guru->nip);
        }

        if ($baseUsername === '') {
            $namaTanpaGelarBelakang = explode(',', $guru->nama_lengkap)[0];
            $namaBersih             = preg_replace('/^(Drs\.|Dra\.|Dr\.|Prof\.|Ir\.|H\.|Hj\.)\s+/i', '', trim($namaTanpaGelarBelakang));
            $baseUsername           = Str::slug($namaBersih, '');
        }

        if ($baseUsername === '') {
            $baseUsername = 'guru' . $guru->id;
        }

        $username = $baseUsername;
        $counter  = 1;
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        // 2. Susun email unik untuk tabel users
        $emailUser     = !empty($guru->email) ? trim($guru->email) : '';
        $emailTerpakai = $emailUser === '' ? true : User::where('email', $emailUser)->exists();

        if ($emailTerpakai) {
            $baseEmail = $username . '@guru.sekolah.sch.id';
            $emailUser = $baseEmail;
            $eCounter  = 1;
            while (User::where('email', $emailUser)->exists()) {
                $emailUser = $username . $eCounter . '@guru.sekolah.sch.id';
                $eCounter++;
            }
        }

        $defaultPassword = 'guru123';

        User::create([
            'name'     => $guru->nama_lengkap,
            'username' => $username,
            'email'    => $emailUser,
            'password' => Hash::make($defaultPassword),
            'role'     => 'guru',
            'guru_id'  => $guru->id,
        ]);

        return [
            'username' => $username,
            'password' => $defaultPassword,
        ];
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
            'nip.unique'                  => 'NIP tersebut sudah terdaftar pada guru lain.',
            'nama_lengkap.required'       => 'Nama lengkap guru wajib diisi.',
            'nama_lengkap.min'            => 'Nama lengkap minimal 3 karakter.',
            'jenis_kelamin.required'      => 'Jenis kelamin wajib dipilih.',
            'tanggal_lahir.required'      => 'Tanggal lahir wajib diisi.',
            'email.email'                 => 'Format alamat email tidak valid.',
            'email.unique'                => 'Email tersebut sudah terdaftar pada guru lain.',
            'status_guru.required'        => 'Status kepegawaian guru wajib dipilih.',
            'tugas_tambahan_ids.*.exists' => 'Pilihan tugas tambahan tidak valid.',
        ];
    }

    public function show($id)
    {
        $guru = Guru::with('tugasTambahans')->findOrFail($id);

        // Ambil seluruh riwayat mengajar (Mapel, Kelas, & Tahun Pelajaran)
        $riwayatMengajar = $guru->pembelajarans()
            ->with(['mataPelajaran', 'kelas.jurusan', 'pengaturan'])
            ->get()
            ->sortByDesc(function ($item) {
                $ta  = $item->pengaturan->tahun_ajaran ?? '';
                $sem = ($item->pengaturan->semester ?? '') === 'Genap' ? '2' : '1';
                return $ta . '-' . $sem;
            })
            ->values();

        $tugasLabel = $guru->tugasTambahans->isNotEmpty()
            ? $guru->tugasTambahans->pluck('nama_tugas')->implode(', ')
            : ($guru->tugas_tambahan ?: '-');

        return response()->json([
            'success' => true,
            'guru'    => [
                'id'             => $guru->id,
                'nip'            => $guru->nip,
                'nama_lengkap'   => $guru->nama_lengkap,
                'tugas_tambahan' => $tugasLabel,
                'username'       => User::where('guru_id', $guru->id)->value('username') ?: '-',
                'jenis_kelamin'  => $guru->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                'tanggal_lahir'  => $guru->tanggal_lahir
                    ? $guru->tanggal_lahir->translatedFormat('d F Y')
                    : '-',
                'alamat'         => $guru->alamat ?: '-',
                'no_telp'        => $guru->no_telp ?: '-',
                'email'          => $guru->email ?: '-',
                'status_guru'    => $guru->status_guru,
            ],
            'riwayat' => $riwayatMengajar,
        ]);
    }

    public function export(Request $request)
    {
        $search   = $request->get('search');
        $namaFile = 'Data_Guru_' . date('Y-m-d') . '.xlsx';

        return Excel::download(new GuruExport($search), $namaFile);
    }

    public function resetPassword($id)
    {
        $guru            = Guru::with('user')->findOrFail($id);
        $defaultPassword = 'guru123';

        if ($guru->user) {
            $guru->user->update([
                'password' => Hash::make($defaultPassword),
            ]);

            return redirect()->route('guru.index')
                ->with('success', "Password untuk {$guru->nama_lengkap} (Username: {$guru->user->username}) berhasil direset menjadi: {$defaultPassword}");
        }

        // Jika guru belum punya akun di tabel users, buatkan otomatis
        $akun          = $this->buatAkunUserUntukGuru($guru);
        $guru->load('user');
        $usernameAktif = $akun['username'] ?? ($guru->user->username ?? '-');

        return redirect()->route('guru.index')
            ->with('success', "Akun login untuk {$guru->nama_lengkap} berhasil dibuat! Username: {$usernameAktif}, Password: {$defaultPassword}");
    }
}