<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_log', function (Blueprint $table): void {
            $table->string('jenis_pesan', 100)->change();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_log', function (Blueprint $table): void {
            $table->enum('jenis_pesan', ['Penawaran', 'Follow-up', 'Informasi', 'Lainnya'])->change();
        });
    }
};
