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
            if (!Schema::hasColumn('kelas', 'tgl_ujian')) {
                $table->date('tgl_ujian')->nullable()->after('status_ujian');
            }
            if (!Schema::hasColumn('kelas', 'jumlah_lulus')) {
                $table->unsignedInteger('jumlah_lulus')->nullable()->after('tgl_ujian');
            }
            if (!Schema::hasColumn('kelas', 'jumlah_tidak_lulus')) {
                $table->unsignedInteger('jumlah_tidak_lulus')->nullable()->after('jumlah_lulus');
            }
            if (!Schema::hasColumn('kelas', 'catatan_monitoring')) {
                $table->text('catatan_monitoring')->nullable()->after('jumlah_tidak_lulus');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('kelas')) {
            return;
        }

        Schema::table('kelas', function (Blueprint $table) {
            foreach (['catatan_monitoring', 'jumlah_tidak_lulus', 'jumlah_lulus', 'tgl_ujian'] as $col) {
                if (Schema::hasColumn('kelas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
