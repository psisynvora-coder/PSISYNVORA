<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            if (!Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $table->foreignId('kelas_id')->nullable()->after('jadwal_id')->constrained('kelas')->nullOnDelete();
            }
            if (!Schema::hasColumn('pendaftarans', 'penempatan_oleh_owner')) {
                $table->boolean('penempatan_oleh_owner')->default(false)->after('kelas_id');
            }
            if (!Schema::hasColumn('pendaftarans', 'status_pembayaran')) {
                $table->string('status_pembayaran', 40)->default('Belum Bayar')->after('penempatan_oleh_owner');
            }
            if (!Schema::hasColumn('pendaftarans', 'bukti_pembayaran')) {
                $table->string('bukti_pembayaran')->nullable()->after('status_pembayaran');
            }
            if (!Schema::hasColumn('pendaftarans', 'catatan_pembayaran')) {
                $table->text('catatan_pembayaran')->nullable()->after('bukti_pembayaran');
            }
            if (!Schema::hasColumn('pendaftarans', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('catatan_pembayaran');
            }
        });

        Schema::table('waiting_lists', function (Blueprint $table) {
            $table->unique('pendaftaran_id', 'waiting_lists_pendaftaran_id_unique');
        });
    }

    public function down()
    {
        Schema::table('waiting_lists', function (Blueprint $table) {
            $table->dropUnique('waiting_lists_pendaftaran_id_unique');
        });

        Schema::table('pendaftarans', function (Blueprint $table) {
            if (Schema::hasColumn('pendaftarans', 'kelas_id')) {
                $table->dropConstrainedForeignId('kelas_id');
            }
            $dropCols = array_values(array_filter([
                'penempatan_oleh_owner',
                'status_pembayaran',
                'bukti_pembayaran',
                'catatan_pembayaran',
                'verified_at',
            ], fn ($col) => Schema::hasColumn('pendaftarans', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
