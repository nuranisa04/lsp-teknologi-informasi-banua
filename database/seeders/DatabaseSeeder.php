<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::firstOrCreate([
            'nama_role' => 'Admin LSP',
        ]);

        $pimpinanRole = Role::firstOrCreate([
            'nama_role' => 'Pimpinan',
        ]);

        $admin = User::updateOrCreate(
            [
                'email' => 'admin@lsptib.co.id',
            ],
            [
                'id_role' => $adminRole->id_role,
                'nama' => 'Admin LSP',
                'password' => Hash::make('password'),
                'no_whatsapp' => null,
                'status' => 'aktif',
            ]
        );
        $admin->forceFill(['password_set_at' => now()])->save();

        $pimpinan = User::updateOrCreate(
            [
                'email' => 'pimpinan@lsptib.co.id',
            ],
            [
                'id_role' => $pimpinanRole->id_role,
                'nama' => 'Pimpinan',
                'password' => Hash::make('password'),
                'no_whatsapp' => null,
                'status' => 'aktif',
            ]
        );
        $pimpinan->forceFill(['password_set_at' => now()])->save();
    }
}
