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
        Schema::create('class_opening_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_students')->default(5);
            $table->unsignedInteger('max_students')->default(13);
            $table->boolean('require_previous_period_completed')->default(true);
            $table->boolean('require_previous_exam_completed')->default(true);
            $table->string('rule_no_experience_placement')->default('Penempatan awal berdasarkan jenjang pendidikan');
            $table->string('rule_with_experience_placement')->default('Wajib mengikuti tes penempatan terlebih dahulu');
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_opening_rules');
    }
};
