<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pendaftarans') && !Schema::hasColumn('pendaftarans', 'penempatan_at')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->timestamp('penempatan_at')->nullable()->after('penempatan_oleh_owner');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pendaftarans') && Schema::hasColumn('pendaftarans', 'penempatan_at')) {
            Schema::table('pendaftarans', function (Blueprint $table) {
                $table->dropColumn('penempatan_at');
            });
        }
    }
};
