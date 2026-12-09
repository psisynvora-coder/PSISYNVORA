<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pembayaran_transaksis')) {
            Schema::table('pembayaran_transaksis', function (Blueprint $table) {
                if (!Schema::hasColumn('pembayaran_transaksis', 'referensi_transaksi')) {
                    $table->string('referensi_transaksi', 100)->nullable()->after('bukti_pembayaran');
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'nomor_kuitansi')) {
                    $table->string('nomor_kuitansi', 60)->nullable()->index()->after('referensi_transaksi');
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'penerima_tunai')) {
                    $table->string('penerima_tunai', 150)->nullable()->after('nomor_kuitansi');
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'tanggal_bayar')) {
                    $table->timestamp('tanggal_bayar')->nullable()->after('penerima_tunai');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran_transaksis')) {
            Schema::table('pembayaran_transaksis', function (Blueprint $table) {
                foreach (['tanggal_bayar', 'penerima_tunai', 'nomor_kuitansi', 'referensi_transaksi'] as $col) {
                    if (Schema::hasColumn('pembayaran_transaksis', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
