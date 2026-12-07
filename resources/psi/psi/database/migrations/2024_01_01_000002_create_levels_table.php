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
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedTinyInteger('level_number'); // 1 atau 2
            $table->string('name'); // e.g. Children Level 1, Elementary Level 1, dsb.
            $table->text('description')->nullable();
            $table->boolean('requires_exam')->default(false); // true untuk Level 2 (mensyaratkan lulus ujian dari Level 1)
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['course_id', 'level_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('levels');
    }
};
