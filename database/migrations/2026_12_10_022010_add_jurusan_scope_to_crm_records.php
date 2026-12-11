<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ([
            'riwayat_interaksi',
            'follow_up',
            'jadwal_meeting',
            'status_kerja_sama_calon_mitra',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('id_jurusan_mitra')
                    ->nullable()
                    ->constrained('jurusan_mitra', 'id_jurusan_mitra')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ([
            'riwayat_interaksi',
            'follow_up',
            'jadwal_meeting',
            'status_kerja_sama_calon_mitra',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('id_jurusan_mitra');
            });
        }
    }
};
