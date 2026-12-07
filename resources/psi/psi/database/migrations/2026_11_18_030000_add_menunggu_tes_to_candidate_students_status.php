<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE candidate_students MODIFY COLUMN status ENUM('menunggu', 'menunggu_tes', 'diproses_saw', 'ditempatkan', 'dikonfirmasi', 'menolak', 'batal') NOT NULL DEFAULT 'menunggu'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE candidate_students MODIFY COLUMN status ENUM('menunggu', 'diproses_saw', 'ditempatkan', 'dikonfirmasi', 'menolak', 'batal') NOT NULL DEFAULT 'menunggu'");
    }
};
