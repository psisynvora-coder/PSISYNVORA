<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tes_penempatans')) {
            return;
        }

        Schema::table('tes_penempatans', function (Blueprint $table) {
            if (!Schema::hasColumn('tes_penempatans', 'jadwal_tes_at')) {
                $table->timestamp('jadwal_tes_at')->nullable()->after('dinilai_at');
            }
            if (!Schema::hasColumn('tes_penempatans', 'jadwal_tes_dikirim_at')) {
                $table->timestamp('jadwal_tes_dikirim_at')->nullable()->after('jadwal_tes_at');
            }
            if (!Schema::hasColumn('tes_penempatans', 'catatan_jadwal_tes')) {
                $table->string('catatan_jadwal_tes', 255)->nullable()->after('jadwal_tes_dikirim_at');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('tes_penempatans')) {
            return;
        }

        Schema::table('tes_penempatans', function (Blueprint $table) {
            foreach (['catatan_jadwal_tes', 'jadwal_tes_dikirim_at', 'jadwal_tes_at'] as $col) {
                if (Schema::hasColumn('tes_penempatans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
