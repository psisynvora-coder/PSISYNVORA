<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('pembayaran_transaksis')) {
            Schema::create('pembayaran_transaksis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
                $table->string('jenis_pembayaran', 20); // DP, Lunas, Pelunasan
                $table->string('metode_pembayaran', 20); // QRIS, Tunai
                $table->unsignedInteger('nominal');
                $table->string('bukti_pembayaran')->nullable();
                $table->string('status', 30)->default('Menunggu Verifikasi'); // Menunggu Verifikasi, Terverifikasi, Perlu Perbaikan
                $table->text('catatan')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('pembayaran_transaksis');
    }
};
