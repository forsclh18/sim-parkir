<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // GANTI password default ini setelah login pertama (atau set SEED_PASSWORD di .env).
        $password = env('SEED_PASSWORD', 'password');

        $users = [
            ['name' => 'Super Admin', 'email' => 'superadmin@parkir.test', 'role' => Role::SuperAdmin, 'is_protected' => true],
            ['name' => 'Admin',       'email' => 'admin@parkir.test',      'role' => Role::Admin,      'is_protected' => false],
            ['name' => 'Petugas 1',   'email' => 'petugas@parkir.test',    'role' => Role::Petugas,    'is_protected' => false],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data + ['password' => $password, 'is_active' => true, 'email_verified_at' => now()],
            );
        }
    }
}
