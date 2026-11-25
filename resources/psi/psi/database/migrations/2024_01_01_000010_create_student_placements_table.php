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
        Schema::create('student_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_student_id')->unique()->constrained('candidate_students')->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained('class_groups')->cascadeOnDelete();
            $table->foreignId('saw_score_id')->nullable()->constrained('saw_scores')->nullOnDelete();
            $table->foreignId('placed_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('placement_date')->useCurrent();
            $table->enum('confirmation_status', ['menunggu', 'bersedia', 'tidak_bersedia'])->default('menunggu');
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_placements');
    }
};
