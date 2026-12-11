<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OLD_ROLE_NAME = 'Mitra (PIC Perusahaan)';

    private const NEW_ROLE_NAME = 'PIC Mitra';

    public function up(): void
    {
        $oldRole = DB::table('roles')
            ->where('nama_role', self::OLD_ROLE_NAME)
            ->first();
        $newRoleExists = DB::table('roles')
            ->where('nama_role', self::NEW_ROLE_NAME)
            ->exists();

        if ($oldRole === null) {
            return;
        }

        if ($newRoleExists) {
            throw new RuntimeException('Both the old and new PIC Mitra roles exist; resolve the duplicate before migrating.');
        }

        DB::table('roles')
            ->where('id_role', $oldRole->id_role)
            ->update([
                'nama_role' => self::NEW_ROLE_NAME,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        $newRole = DB::table('roles')
            ->where('nama_role', self::NEW_ROLE_NAME)
            ->first();
        $oldRoleExists = DB::table('roles')
            ->where('nama_role', self::OLD_ROLE_NAME)
            ->exists();

        if ($newRole === null) {
            return;
        }

        if ($oldRoleExists) {
            throw new RuntimeException('Both the old and new PIC Mitra roles exist; resolve the duplicate before rolling back.');
        }

        DB::table('roles')
            ->where('id_role', $newRole->id_role)
            ->update([
                'nama_role' => self::OLD_ROLE_NAME,
                'updated_at' => now(),
            ]);
    }
};
