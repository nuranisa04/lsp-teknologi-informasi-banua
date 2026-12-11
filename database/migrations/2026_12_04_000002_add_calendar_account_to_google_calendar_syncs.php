<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('google_calendar', function (Blueprint $table): void {
            $table->foreignId('id_akun_google_calendar')
                ->nullable()
                ->after('id_meeting')
                ->constrained('akun_google_calendar', 'id_akun_google_calendar')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('google_calendar', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('id_akun_google_calendar');
        });
    }
};
