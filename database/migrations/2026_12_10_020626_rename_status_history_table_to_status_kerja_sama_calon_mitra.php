<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('status_calon_mitra', 'status_kerja_sama_calon_mitra');
    }

    public function down(): void
    {
        Schema::rename('status_kerja_sama_calon_mitra', 'status_calon_mitra');
    }
};
