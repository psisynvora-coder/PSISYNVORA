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
        Schema::create('class_opening_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->constrained('class_groups')->cascadeOnDelete();
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('waiting_count')->default(0);
            $table->unsignedInteger('min_quota')->default(5);
            $table->unsignedInteger('max_quota')->default(13);
            $table->boolean('is_quota_eligible')->default(false);
            $table->boolean('is_period_completed')->default(false);
            $table->boolean('is_exam_completed')->default(false);
            $table->enum('result', ['layak', 'belum_layak'])->default('belum_layak');
            $table->enum('status', ['menunggu', 'diproses', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('notes')->nullable();
            $table->timestamp('evaluated_at')->useCurrent();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_opening_evaluations');
    }
};
