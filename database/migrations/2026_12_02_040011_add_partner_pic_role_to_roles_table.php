<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLE_NAME = 'Mitra (PIC Perusahaan)';

    public function up(): void
    {
        if (DB::table('roles')->where('nama_role', self::ROLE_NAME)->exists()) {
            return;
        }

        DB::table('roles')->insert([
            'nama_role' => self::ROLE_NAME,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $roleId = DB::table('roles')
            ->where('nama_role', self::ROLE_NAME)
            ->value('id_role');

        if ($roleId === null || DB::table('users')->where('id_role', $roleId)->exists()) {
            return;
        }

        DB::table('roles')->where('id_role', $roleId)->delete();
    }
};
