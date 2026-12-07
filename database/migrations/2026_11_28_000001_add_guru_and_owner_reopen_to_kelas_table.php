<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('kelas')) {
            Schema::table('kelas', function (Blueprint $table) {
                if (!Schema::hasColumn('kelas', 'nama_guru')) {
                    $table->string('nama_guru', 120)->nullable()->after('jadwal_id');
                }
                if (!Schema::hasColumn('kelas', 'owner_approved_reopen')) {
                    $table->boolean('owner_approved_reopen')->default(false)->after('status');
                }
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('kelas')) {
            Schema::table('kelas', function (Blueprint $table) {
                if (Schema::hasColumn('kelas', 'owner_approved_reopen')) {
                    $table->dropColumn('owner_approved_reopen');
                }
                if (Schema::hasColumn('kelas', 'nama_guru')) {
                    $table->dropColumn('nama_guru');
                }
            });
        }
    }
};
