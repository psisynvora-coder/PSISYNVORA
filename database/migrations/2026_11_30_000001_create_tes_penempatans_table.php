<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tes_penempatans')) {
            Schema::create('tes_penempatans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pendaftaran_id')->unique()->constrained('pendaftarans')->cascadeOnDelete();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->json('komponen_nilai')->nullable();
                $table->decimal('total_nilai', 8, 2)->nullable();
                $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
                $table->foreignId('jadwal_id')->nullable()->constrained('jadwals')->nullOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                $table->string('keputusan_penempatan', 80)->nullable();
                $table->text('catatan_owner')->nullable();
                $table->string('status_hasil', 40)->default('Belum Dinilai'); // Belum Dinilai, Sudah Dinilai, Selesai Penempatan
                $table->timestamp('dinilai_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('waiting_lists', function (Blueprint $table) {
            if (!Schema::hasColumn('waiting_lists', 'level_id')) {
                $table->foreignId('level_id')->nullable()->after('kelas_id')->constrained('levels')->nullOnDelete();
            }
            if (!Schema::hasColumn('waiting_lists', 'jadwal_id')) {
                $table->foreignId('jadwal_id')->nullable()->after('level_id')->constrained('jadwals')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('waiting_lists', function (Blueprint $table) {
            if (Schema::hasColumn('waiting_lists', 'jadwal_id')) {
                $table->dropConstrainedForeignId('jadwal_id');
            }
            if (Schema::hasColumn('waiting_lists', 'level_id')) {
                $table->dropConstrainedForeignId('level_id');
            }
        });

        Schema::dropIfExists('tes_penempatans');
    }
};
