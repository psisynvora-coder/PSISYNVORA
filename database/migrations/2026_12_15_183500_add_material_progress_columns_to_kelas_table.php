<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('kelas')) {
            return;
        }

        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'total_pertemuan')) {
                $table->unsignedSmallInteger('total_pertemuan')->nullable()->after('catatan_monitoring');
            }
            if (!Schema::hasColumn('kelas', 'pertemuan_terlaksana')) {
                $table->unsignedSmallInteger('pertemuan_terlaksana')->default(0)->after('total_pertemuan');
            }
            if (!Schema::hasColumn('kelas', 'batas_peringatan_materi')) {
                $table->unsignedSmallInteger('batas_peringatan_materi')->nullable()->after('pertemuan_terlaksana');
            }
            if (!Schema::hasColumn('kelas', 'batas_penutupan_materi')) {
                $table->unsignedSmallInteger('batas_penutupan_materi')->nullable()->after('batas_peringatan_materi');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('kelas')) {
            return;
        }

        Schema::table('kelas', function (Blueprint $table) {
            $drop = [];
            foreach (['batas_penutupan_materi', 'batas_peringatan_materi', 'pertemuan_terlaksana', 'total_pertemuan'] as $col) {
                if (Schema::hasColumn('kelas', $col)) {
                    $drop[] = $col;
                }
            }
            if (!empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
