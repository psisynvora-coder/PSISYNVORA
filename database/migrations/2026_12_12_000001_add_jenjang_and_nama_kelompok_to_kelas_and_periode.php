<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kelas')) {
            Schema::table('kelas', function (Blueprint $table) {
                if (!Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
                    $table->string('jenjang_pendidikan', 30)->nullable()->after('jadwal_id');
                }
                if (!Schema::hasColumn('kelas', 'nama_kelompok')) {
                    $table->string('nama_kelompok', 120)->nullable()->after('jenjang_pendidikan');
                }
                $table->index(['jenjang_pendidikan', 'level_id', 'jadwal_id'], 'idx_kelas_jenjang_level_jadwal');
            });
        }

        if (Schema::hasTable('periode_pembukaan_kelas')) {
            Schema::table('periode_pembukaan_kelas', function (Blueprint $table) {
                if (!Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan')) {
                    $table->string('jenjang_pendidikan', 30)->nullable()->after('jadwal_id');
                }
                $table->index(['jenjang_pendidikan', 'level_id', 'jadwal_id', 'status'], 'idx_periode_jenjang_group_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('periode_pembukaan_kelas')) {
            Schema::table('periode_pembukaan_kelas', function (Blueprint $table) {
                $table->dropIndex('idx_periode_jenjang_group_status');
                if (Schema::hasColumn('periode_pembukaan_kelas', 'jenjang_pendidikan')) {
                    $table->dropColumn('jenjang_pendidikan');
                }
            });
        }

        if (Schema::hasTable('kelas')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropIndex('idx_kelas_jenjang_level_jadwal');
                if (Schema::hasColumn('kelas', 'nama_kelompok')) {
                    $table->dropColumn('nama_kelompok');
                }
                if (Schema::hasColumn('kelas', 'jenjang_pendidikan')) {
                    $table->dropColumn('jenjang_pendidikan');
                }
            });
        }
    }
};
