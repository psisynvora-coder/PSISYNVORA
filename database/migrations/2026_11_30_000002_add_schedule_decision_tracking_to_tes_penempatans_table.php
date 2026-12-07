<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tes_penempatans')) {
            Schema::table('tes_penempatans', function (Blueprint $table) {
                if (!Schema::hasColumn('tes_penempatans', 'jadwal_awal_id')) {
                    $table->foreignId('jadwal_awal_id')->nullable()->after('jadwal_id')->constrained('jadwals')->nullOnDelete();
                }
                if (!Schema::hasColumn('tes_penempatans', 'status_jadwal_awal')) {
                    $table->string('status_jadwal_awal', 40)->nullable()->after('jadwal_awal_id');
                }
                if (!Schema::hasColumn('tes_penempatans', 'alternatif_kelas_ids')) {
                    $table->json('alternatif_kelas_ids')->nullable()->after('status_jadwal_awal');
                }
                if (!Schema::hasColumn('tes_penempatans', 'keputusan_siswa')) {
                    $table->string('keputusan_siswa', 60)->nullable()->after('keputusan_penempatan');
                }
                if (!Schema::hasColumn('tes_penempatans', 'keputusan_siswa_at')) {
                    $table->timestamp('keputusan_siswa_at')->nullable()->after('keputusan_siswa');
                }
                if (!Schema::hasColumn('tes_penempatans', 'jadwal_akhir_id')) {
                    $table->foreignId('jadwal_akhir_id')->nullable()->after('keputusan_siswa_at')->constrained('jadwals')->nullOnDelete();
                }
                if (!Schema::hasColumn('tes_penempatans', 'dibatalkan_at')) {
                    $table->timestamp('dibatalkan_at')->nullable()->after('jadwal_akhir_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tes_penempatans')) {
            Schema::table('tes_penempatans', function (Blueprint $table) {
                foreach (['jadwal_akhir_id', 'jadwal_awal_id'] as $fkCol) {
                    if (Schema::hasColumn('tes_penempatans', $fkCol)) {
                        $table->dropConstrainedForeignId($fkCol);
                    }
                }
                $cols = array_values(array_filter(
                    ['status_jadwal_awal', 'alternatif_kelas_ids', 'keputusan_siswa', 'keputusan_siswa_at', 'dibatalkan_at'],
                    fn (string $c) => Schema::hasColumn('tes_penempatans', $c)
                ));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
