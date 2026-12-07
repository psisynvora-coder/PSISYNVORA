<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('candidate_students', function (Blueprint $table) {
            if (!Schema::hasColumn('candidate_students', 'assessed_by')) {
                $table->foreignId('assessed_by')->nullable()->after('placement_test_notes')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('candidate_students', 'assessed_at')) {
                $table->timestamp('assessed_at')->nullable()->after('assessed_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('candidate_students', function (Blueprint $table) {
            if (Schema::hasColumn('candidate_students', 'assessed_by')) {
                $table->dropForeign(['assessed_by']);
                $table->dropColumn(['assessed_by']);
            }
            if (Schema::hasColumn('candidate_students', 'assessed_at')) {
                $table->dropColumn(['assessed_at']);
            }
        });
    }
};
