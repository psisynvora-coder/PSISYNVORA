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
            if (!Schema::hasColumn('candidate_students', 'placement_test_date')) {
                $table->dateTime('placement_test_date')->nullable()->after('placement_test_status');
            }
            if (!Schema::hasColumn('candidate_students', 'placement_test_info')) {
                $table->text('placement_test_info')->nullable()->after('placement_test_date');
            }
            if (!Schema::hasColumn('candidate_students', 'confirmation_status')) {
                $table->enum('confirmation_status', ['menunggu', 'bersedia', 'tidak_bersedia'])->default('menunggu')->after('assessed_at');
            }
            if (!Schema::hasColumn('candidate_students', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('confirmation_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('candidate_students', function (Blueprint $table) {
            if (Schema::hasColumn('candidate_students', 'placement_test_date')) {
                $table->dropColumn('placement_test_date');
            }
            if (Schema::hasColumn('candidate_students', 'placement_test_info')) {
                $table->dropColumn('placement_test_info');
            }
            if (Schema::hasColumn('candidate_students', 'confirmation_status')) {
                $table->dropColumn('confirmation_status');
            }
            if (Schema::hasColumn('candidate_students', 'confirmed_at')) {
                $table->dropColumn('confirmed_at');
            }
        });
    }
};
