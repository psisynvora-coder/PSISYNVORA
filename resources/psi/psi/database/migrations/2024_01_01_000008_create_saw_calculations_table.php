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
        Schema::create('saw_calculations', function (Blueprint $table) {
            $table->id();
            $table->string('batch_code')->unique(); // e.g. "SAW-202611-001"
            $table->foreignId('class_group_id')->constrained('class_groups')->cascadeOnDelete();
            $table->foreignId('processed_by')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('total_candidates')->default(0);
            $table->enum('status', ['draft', 'selesai', 'diterapkan'])->default('selesai');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saw_calculations');
    }
};
