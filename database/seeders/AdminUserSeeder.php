<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name'     => 'Administrator',
                'email'    => 'admin@wiraharapan.sch.id',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
                'guru_id'  => null,
            ]
        );
    }
}