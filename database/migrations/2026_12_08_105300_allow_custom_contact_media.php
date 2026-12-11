<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aktivitas_kontak', function (Blueprint $table): void {
            $table->string('media', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('aktivitas_kontak', function (Blueprint $table): void {
            $table->enum('media', ['WhatsApp', 'Telepon', 'Email', 'Lainnya'])->change();
        });
    }
};
