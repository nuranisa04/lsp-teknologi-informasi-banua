<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('status_calon_mitra')
            ->where('status', 'Siap Mendaftar')
            ->update(['status' => 'Diterima']);

        Schema::table('status_calon_mitra', function (Blueprint $table) {
            $table->enum('status', [
                'Belum Dihubungi',
                'Sudah Dihubungi',
                'Merespons',
                'Follow-up',
                'Meeting',
                'Diterima',
                'Ditolak',
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('status_calon_mitra', function (Blueprint $table) {
            $table->enum('status', [
                'Belum Dihubungi',
                'Sudah Dihubungi',
                'Merespons',
                'Follow-up',
                'Meeting',
                'Diterima',
                'Ditolak',
                'Siap Mendaftar',
            ])->change();
        });
    }
};
