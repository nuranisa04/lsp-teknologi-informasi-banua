<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun_google_calendar', function (Blueprint $table): void {
            $table->id('id_akun_google_calendar');
            $table->foreignId('id_user')->unique()->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('google_id')->unique();
            $table->string('email_google');
            $table->text('access_token');
            $table->text('refresh_token');
            $table->dateTime('token_expires_at')->nullable();
            $table->text('scope');
            $table->enum('status_koneksi', ['Terhubung', 'Terputus'])->default('Terhubung');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun_google_calendar');
    }
};
