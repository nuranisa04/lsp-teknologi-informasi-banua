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
        $jurusanPicForeignKey = collect(Schema::getForeignKeys('jurusan_pic'))
            ->first(static fn (array $foreignKey): bool => $foreignKey['columns'] === ['id_jurusan']);

        if ($jurusanPicForeignKey !== null) {
            Schema::table('jurusan_pic', function (Blueprint $table) use ($jurusanPicForeignKey): void {
                $table->dropForeign($jurusanPicForeignKey['name']);
            });
        }

        $jurusanPicPrimaryKey = collect(Schema::getIndexes('jurusan_pic'))
            ->first(static fn (array $index): bool => $index['primary']);

        if ($jurusanPicPrimaryKey !== null && $jurusanPicPrimaryKey['columns'] === ['id_jurusan', 'id_pic']) {
            Schema::table('jurusan_pic', function (Blueprint $table): void {
                $table->dropPrimary();
            });
        }

        if (Schema::hasColumn('jurusan_mitra', 'id_jurusan')) {
            Schema::table('jurusan_mitra', function (Blueprint $table): void {
                $table->renameColumn('id_jurusan', 'id_jurusan_mitra');
            });
        }

        if (Schema::hasColumn('jurusan_pic', 'id_jurusan')) {
            Schema::table('jurusan_pic', function (Blueprint $table): void {
                $table->renameColumn('id_jurusan', 'id_jurusan_mitra');
            });
        }

        if (! Schema::hasColumn('jurusan_pic', 'id_jurusan_pic')) {
            Schema::table('jurusan_pic', function (Blueprint $table): void {
                $table->id('id_jurusan_pic')->first();
            });
        }

        $hasJurusanPicUniqueIndex = collect(Schema::getIndexes('jurusan_pic'))
            ->contains(static fn (array $index): bool => $index['unique']
                && $index['columns'] === ['id_jurusan_mitra', 'id_pic']);

        if (! $hasJurusanPicUniqueIndex) {
            Schema::table('jurusan_pic', function (Blueprint $table): void {
                $table->unique(
                    ['id_jurusan_mitra', 'id_pic'],
                    'jurusan_pic_jurusan_mitra_id_pic_unique'
                );
            });
        }

        $hasJurusanPicForeignKey = collect(Schema::getForeignKeys('jurusan_pic'))
            ->contains(static fn (array $foreignKey): bool => $foreignKey['columns'] === ['id_jurusan_mitra']
                && $foreignKey['foreign_table'] === 'jurusan_mitra'
                && $foreignKey['foreign_columns'] === ['id_jurusan_mitra']);

        if (! $hasJurusanPicForeignKey) {
            Schema::table('jurusan_pic', function (Blueprint $table): void {
                $table->foreign(
                    'id_jurusan_mitra',
                    'jurusan_pic_jurusan_mitra_foreign'
                )->references('id_jurusan_mitra')->on('jurusan_mitra')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->dropForeign('jurusan_pic_jurusan_mitra_foreign');
            $table->dropUnique('jurusan_pic_jurusan_mitra_id_pic_unique');
            $table->dropColumn('id_jurusan_pic');
        });

        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->renameColumn('id_jurusan_mitra', 'id_jurusan');
        });

        Schema::table('jurusan_mitra', function (Blueprint $table) {
            $table->renameColumn('id_jurusan_mitra', 'id_jurusan');
        });

        Schema::table('jurusan_pic', function (Blueprint $table) {
            $table->primary(['id_jurusan', 'id_pic']);
            $table->foreign('id_jurusan')
                ->references('id_jurusan')
                ->on('jurusan_mitra')
                ->cascadeOnDelete();
        });
    }
};
