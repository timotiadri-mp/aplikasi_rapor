<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = Auth::user();
        $guru = $this->resolveGuru($user);

        return view('profile.edit', compact('user', 'guru'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $guru = $this->resolveGuru($user);

        $rules = [
            'name'     => ['required', 'string', 'min:3', 'max:150'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'email'    => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($guru) {
            $rules['email'][]        = Rule::unique('gurus', 'email')->ignore($guru->id);
            $rules['nip']            = ['nullable', 'string', 'max:30', Rule::unique('gurus', 'nip')->ignore($guru->id)];
            $rules['jenis_kelamin']  = ['required', Rule::in(['L', 'P'])];
            $rules['tanggal_lahir']  = ['required', 'date'];
            $rules['no_telp']        = ['nullable', 'string', 'max:20'];
            $rules['alamat']         = ['nullable', 'string', 'max:500'];
        }

        $validated = $request->validate($rules, [
            'name.required'          => 'Nama lengkap wajib diisi.',
            'name.min'               => 'Nama lengkap minimal 3 karakter.',
            'username.required'      => 'Username wajib diisi.',
            'username.alpha_dash'    => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique'        => 'Username ini sudah digunakan oleh akun lain.',
            'email.required'         => 'Alamat email wajib diisi.',
            'email.email'            => 'Format alamat email tidak valid.',
            'email.unique'           => 'Email ini sudah digunakan oleh akun atau guru lain.',
            'nip.unique'             => 'NIP tersebut sudah terdaftar pada guru lain.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
        ]);

        $namaBersih  = trim(strip_tags($validated['name']));
        $emailBersih = trim($validated['email']);

        DB::beginTransaction();
        try {
            $userData = [
                'name'     => $namaBersih,
                'username' => trim($validated['username']),
                'email'    => $emailBersih,
            ];

            if ($guru && empty($user->guru_id)) {
                $userData['guru_id'] = $guru->id;
            }

            $user->update($userData);

            if ($guru) {
                $nipBersih    = isset($validated['nip']) ? trim(strip_tags($validated['nip'])) : null;
                $telpBersih   = isset($validated['no_telp']) ? trim(strip_tags($validated['no_telp'])) : null;
                $alamatBersih = isset($validated['alamat']) ? trim(strip_tags($validated['alamat'])) : null;

                $guru->update([
                    'nama_lengkap'  => $namaBersih,
                    'email'         => $emailBersih,
                    'nip'           => $nipBersih !== '' ? $nipBersih : null,
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'no_telp'       => $telpBersih !== '' ? $telpBersih : null,
                    'alamat'        => $alamatBersih !== '' ? $alamatBersih : null,
                ]);
            }

            DB::commit();
            return back()->with('success', 'Profil dan data guru berhasil diperbarui!');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui profil: ' . $e->getMessage());
        }
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required'         => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required'                 => 'Kata sandi baru wajib diisi.',
            'password.min'                      => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed'                => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui!');
    }

    private function resolveGuru($user): ?Guru
    {
        if (!$user) {
            return null;
        }

        if (!empty($user->guru_id)) {
            return Guru::find($user->guru_id);
        }

        if ($user->isGuru() && !empty($user->email)) {
            return Guru::where('email', $user->email)->first();
        }

        return null;
    }
}