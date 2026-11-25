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
        Schema::create('class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->foreignId('schedule_slot_id')->nullable()->constrained('schedule_slots')->nullOnDelete();
            $table->string('name'); // e.g. "Elementary Level 1 - Reguler"
            $table->string('code')->unique(); // e.g. "GRP-EL1-01"
            $table->unsignedInteger('min_capacity')->default(5); // Batas minimal pembukaan kelas
            $table->unsignedInteger('max_capacity')->default(13); // Batas maksimal kapasitas kelompok
            $table->enum('period_status', ['selesai', 'berjalan', 'menunggu'])->default('selesai');
            $table->enum('exam_status', ['terlaksana', 'menunggu', 'belum'])->default('terlaksana');
            $table->enum('status', ['draft', 'dibuka', 'berjalan', 'penuh', 'selesai'])->default('dibuka');
            $table->string('room')->nullable();
            $table->string('instructor_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_groups');
    }
};
