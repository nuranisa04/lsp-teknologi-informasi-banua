<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('riwayat_interaksi') || ! Schema::hasColumn('riwayat_interaksi', 'tanggal_interaksi')) {
            return;
        }

        try {
            Schema::table('riwayat_interaksi', function (Blueprint $table): void {
                $table->dropIndex(['id_mitra', 'tanggal_interaksi']);
            });
        } catch (Throwable) {
            // The index may have been removed or may not exist on another database engine.
        }

        Schema::table('riwayat_interaksi', function (Blueprint $table): void {
            $table->dropColumn('tanggal_interaksi');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('riwayat_interaksi') || Schema::hasColumn('riwayat_interaksi', 'tanggal_interaksi')) {
            return;
        }

        Schema::table('riwayat_interaksi', function (Blueprint $table): void {
            $table->dateTime('tanggal_interaksi')->nullable();
            $table->index(['id_mitra', 'tanggal_interaksi']);
        });
    }
};
