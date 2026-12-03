<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GuruUserSeeder extends Seeder
{
    public function run(): void
    {
        $gurus = Guru::all();

        foreach ($gurus as $guru) {
            // Lewati jika guru ini sudah memiliki akun user
            if (User::where('guru_id', $guru->id)->exists()) {
                continue;
            }

            // Gunakan NIP sebagai username jika valid, jika tidak pakai slug nama
            $nipBersih = preg_replace('/[^0-9a-zA-Z]/', '', (string) ($guru->nip ?? ''));
            $baseUsername = strlen($nipBersih) >= 5
                ? $nipBersih
                : Str::slug($guru->nama_lengkap ?? 'guru', '_');

            if (empty($baseUsername)) {
                $baseUsername = 'guru_' . $guru->id;
            }

            // Pastikan username unik
            $username = $baseUsername;
            $counter  = 1;
            while (User::where('username', $username)->exists()) {
                $username = $baseUsername . '_' . $counter++;
            }

            // Gunakan email guru jika ada, atau buat email internal unik
            $email = !empty($guru->email) && !User::where('email', $guru->email)->exists()
                ? $guru->email
                : $username . '@wiraharapan.sch.id';

            User::create([
                'name'     => $guru->nama_lengkap ?? ('Guru ' . $guru->id),
                'username' => $username,
                'email'    => $email,
                'password' => Hash::make('guru123'),
                'role'     => 'guru',
                'guru_id'  => $guru->id,
            ]);
        }
    }
}