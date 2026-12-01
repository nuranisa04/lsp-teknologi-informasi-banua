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
        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->dropForeign('jurusan_pic_id_jurusan_foreign');
            $table->dropUnique('jurusan_pic_id_jurusan_id_pic_unique');
        });

        Schema::table('jurusan_mitra', function (Blueprint $table) {
            $table->renameColumn('id_jurusan', 'id_jurusan_mitra');
        });

        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->renameColumn('id_jurusan', 'id_jurusan_mitra');
            $table->unique(
                ['id_jurusan_mitra', 'id_pic'],
                'jurusan_pic_jurusan_mitra_id_pic_unique'
            );
            $table->foreign('id_jurusan_mitra', 'jurusan_pic_jurusan_mitra_foreign')
                ->references('id_jurusan_mitra')
                ->on('jurusan_mitra')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->dropForeign('jurusan_pic_jurusan_mitra_foreign');
            $table->dropUnique('jurusan_pic_jurusan_mitra_id_pic_unique');
        });

        Schema::table('jurusan_mitra', function (Blueprint $table) {
            $table->renameColumn('id_jurusan_mitra', 'id_jurusan');
        });

        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->renameColumn('id_jurusan_mitra', 'id_jurusan');
            $table->unique(['id_jurusan', 'id_pic']);
            $table->foreign('id_jurusan', 'jurusan_pic_id_jurusan_foreign')
                ->references('id_jurusan')
                ->on('jurusan_mitra')
                ->cascadeOnDelete();
        });
    }
};
