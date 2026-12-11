<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_kerja_sama', function (Blueprint $table): void {
            $table->foreignId('id_jurusan_mitra')
                ->nullable()
                ->constrained('jurusan_mitra', 'id_jurusan_mitra')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_kerja_sama', function (Blueprint $table): void {
            $table->dropForeign(['id_jurusan_mitra']);
            $table->dropColumn('id_jurusan_mitra');
        });
    }
};
