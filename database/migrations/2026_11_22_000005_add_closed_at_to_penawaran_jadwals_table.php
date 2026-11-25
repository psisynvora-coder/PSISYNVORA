<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('penawaran_jadwals', function (Blueprint $table) {
            if (!Schema::hasColumn('penawaran_jadwals', 'closed_at')) {
                $table->timestamp('closed_at')->nullable()->after('responded_at');
            }
        });
    }

    public function down()
    {
        Schema::table('penawaran_jadwals', function (Blueprint $table) {
            if (Schema::hasColumn('penawaran_jadwals', 'closed_at')) {
                $table->dropColumn('closed_at');
            }
        });
    }
};
