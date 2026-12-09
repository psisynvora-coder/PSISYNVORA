<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('periode_pembukaan_kelas')) {
            Schema::create('periode_pembukaan_kelas', function (Blueprint $table) {
                $table->id();
                $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
                $table->foreignId('jadwal_id')->constrained('jadwals')->cascadeOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                $table->string('status', 40)->default('aktif'); // aktif, diperpanjang, resmi_dibuka, ditutup_belum_minimum
                $table->timestamp('mulai_at')->nullable();
                $table->timestamp('batas_akhir_at')->nullable();
                $table->unsignedInteger('jumlah_perpanjangan')->default(0);
                $table->foreignId('dibuka_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->text('catatan')->nullable();
                $table->timestamps();

                $table->index(['level_id', 'jadwal_id', 'status'], 'idx_periode_pembukaan_group_status');
            });
        }

        if (Schema::hasTable('pendaftarans')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                if (!Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')) {
                    $table->foreignId('periode_pembukaan_id')->nullable()->constrained('periode_pembukaan_kelas')->nullOnDelete();
                }
                if (!Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_status')) {
                    $table->string('konfirmasi_pembukaan_status', 40)->nullable();
                }
                if (!Schema::hasColumn('pendaftarans', 'konfirmasi_pembukaan_at')) {
                    $table->timestamp('konfirmasi_pembukaan_at')->nullable();
                }
                if (!Schema::hasColumn('pendaftarans', 'alasan_tidak_berminat')) {
                    $table->text('alasan_tidak_berminat')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pendaftarans')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                if (Schema::hasColumn('pendaftarans', 'periode_pembukaan_id')) {
                    $table->dropConstrainedForeignId('periode_pembukaan_id');
                }
                foreach (['alasan_tidak_berminat', 'konfirmasi_pembukaan_at', 'konfirmasi_pembukaan_status'] as $col) {
                    if (Schema::hasColumn('pendaftarans', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('periode_pembukaan_kelas');
    }
};
