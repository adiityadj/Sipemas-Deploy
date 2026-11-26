<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            'superadmin@sipemas.id' => ['Super Admin', 'super_admin'],
            'admin@sipemas.id' => ['Admin Desa', 'admin'],
            'petugas.infrastruktur@sipemas.id' => ['Petugas Infrastruktur', 'petugas'],
            'petugas.kebersihan@sipemas.id' => ['Petugas Kebersihan', 'petugas'],
            'kades@sipemas.id' => ['Kepala Desa', 'kades'],
        ];

        DB::transaction(function () use ($accounts): void {
            foreach ($accounts as $email => [$name, $role]) {
                User::firstOrCreate(['email' => $email], [
                    'name' => $name,
                    'role' => $role,
                    'password' => 'password',
                ]);
            }
        });
    }
}
