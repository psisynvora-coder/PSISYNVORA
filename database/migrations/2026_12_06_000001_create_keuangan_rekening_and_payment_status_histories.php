<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rekening_resmis')) {
            Schema::create('rekening_resmis', function (Blueprint $table) {
                $table->id();
                $table->string('nama_bank', 100);
                $table->string('nama_pemilik', 150);
                $table->string('nomor_rekening', 60);
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('pembayaran_status_histories')) {
            Schema::create('pembayaran_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
                $table->foreignId('pembayaran_transaksi_id')->nullable()->constrained('pembayaran_transaksis')->nullOnDelete();
                $table->string('status_sebelumnya', 60)->nullable();
                $table->string('status_baru', 60);
                $table->text('catatan')->nullable();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('changed_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_status_histories');
        Schema::dropIfExists('rekening_resmis');
    }
};
