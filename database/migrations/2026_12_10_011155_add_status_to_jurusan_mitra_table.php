<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jurusan_mitra', function (Blueprint $table) {
            $table->enum('status', ['Calon', 'Aktif', 'Tidak Aktif'])
                ->default('Calon');
        });

        DB::table('jurusan_mitra')
            ->join('data_mitra', 'data_mitra.id_mitra', '=', 'jurusan_mitra.id_mitra')
            ->update(['jurusan_mitra.status' => DB::raw('data_mitra.status')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jurusan_mitra', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
