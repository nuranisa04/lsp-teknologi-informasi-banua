<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pic_mitra', function (Blueprint $table) {
            $table->uuid('pic_group_id')->nullable()->after('id_pic');
        });

        DB::table('pic_mitra')
            ->select('id_pic')
            ->orderBy('id_pic')
            ->chunkById(100, function ($pics): void {
                foreach ($pics as $pic) {
                    DB::table('pic_mitra')
                        ->where('id_pic', $pic->id_pic)
                        ->update(['pic_group_id' => (string) Str::uuid()]);
                }
            }, 'id_pic');

        Schema::table('pic_mitra', function (Blueprint $table) {
            $table->index('pic_group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pic_mitra', function (Blueprint $table) {
            $table->dropIndex(['pic_group_id']);
            $table->dropColumn('pic_group_id');
        });
    }
};
