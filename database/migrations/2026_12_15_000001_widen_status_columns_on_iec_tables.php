<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['pendaftarans', 'siswas', 'waiting_lists'];

    public function up(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `status` VARCHAR(80) NOT NULL DEFAULT 'Menunggu'");
            }
        }
    }

    public function down(): void
    {
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'status')) {
                $maxLen = (int) (DB::table($table)->selectRaw('MAX(CHAR_LENGTH(status)) as max_len')->value('max_len') ?? 0);
                if ($maxLen <= 30) {
                    DB::statement("ALTER TABLE `{$table}` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'Menunggu'");
                }
            }
        }
    }
};
