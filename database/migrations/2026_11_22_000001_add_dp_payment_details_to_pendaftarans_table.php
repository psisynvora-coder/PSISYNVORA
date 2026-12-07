<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            if (!Schema::hasColumn('pendaftarans', 'metode_pembayaran')) {
                $table->string('metode_pembayaran', 20)->nullable()->after('status_pembayaran');
            }
            if (!Schema::hasColumn('pendaftarans', 'nominal_dp')) {
                $table->unsignedInteger('nominal_dp')->nullable()->after('metode_pembayaran');
            }
            if (!Schema::hasColumn('pendaftarans', 'verified_by')) {
                $table->foreignId('verified_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down()
    {
        Schema::table('pendaftarans', function (Blueprint $table) {
            if (Schema::hasColumn('pendaftarans', 'verified_by')) {
                $table->dropConstrainedForeignId('verified_by');
            }
            $dropCols = array_values(array_filter([
                'metode_pembayaran',
                'nominal_dp',
            ], fn ($col) => Schema::hasColumn('pendaftarans', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
