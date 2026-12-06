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
                if (!Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_by')) {
                    $table->foreignId('admin_reviewed_by')->nullable()->after('catatan')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_at')) {
                    $table->timestamp('admin_reviewed_at')->nullable()->after('admin_reviewed_by');
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'admin_review_note')) {
                    $table->text('admin_review_note')->nullable()->after('admin_reviewed_at');
                }
                if (!Schema::hasColumn('pembayaran_transaksis', 'owner_internal_note')) {
                    $table->text('owner_internal_note')->nullable()->after('admin_review_note');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran_transaksis')) {
            Schema::table('pembayaran_transaksis', function (Blueprint $table) {
                if (Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_by')) {
                    $table->dropConstrainedForeignId('admin_reviewed_by');
                }
                if (Schema::hasColumn('pembayaran_transaksis', 'admin_reviewed_at')) {
                    $table->dropColumn('admin_reviewed_at');
                }
                if (Schema::hasColumn('pembayaran_transaksis', 'admin_review_note')) {
                    $table->dropColumn('admin_review_note');
                }
                if (Schema::hasColumn('pembayaran_transaksis', 'owner_internal_note')) {
                    $table->dropColumn('owner_internal_note');
                }
            });
        }
    }
};
