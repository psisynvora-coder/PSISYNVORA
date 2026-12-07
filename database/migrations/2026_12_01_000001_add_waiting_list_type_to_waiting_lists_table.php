<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('waiting_lists', function (Blueprint $table) {
            if (!Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                $table->string('waiting_list_type', 30)
                    ->default('penempatan')
                    ->after('pendaftaran_id')
                    ->index();
            }
        });

        // Backfill existing rows safely without modifying student data
        if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
            DB::table('waiting_lists')
                ->whereNull('kelas_id')
                ->orWhereIn('status', ['Menunggu Pembukaan Kelas', 'Menunggu Keputusan Siswa', 'Menunggu Konfirmasi Keikutsertaan'])
                ->update(['waiting_list_type' => 'pembukaan_kelas']);
        }
    }

    public function down(): void
    {
        Schema::table('waiting_lists', function (Blueprint $table) {
            if (Schema::hasColumn('waiting_lists', 'waiting_list_type')) {
                $table->dropIndex(['waiting_list_type']);
                $table->dropColumn('waiting_list_type');
            }
        });
    }
};
