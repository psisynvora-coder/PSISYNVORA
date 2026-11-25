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
        Schema::create('candidate_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('registration_number')->unique(); // e.g. "REG-202611-0001"
            $table->string('name');
            $table->string('whatsapp');
            $table->enum('education_level', ['SD', 'SMP', 'SMA', 'Mahasiswa/Umum']);
            $table->boolean('has_course_experience')->default(false); // Belum pernah / Pernah kursus
            $table->foreignId('preferred_schedule_id')->nullable()->constrained('schedule_slots')->nullOnDelete();
            $table->foreignId('target_level_id')->nullable()->constrained('levels')->nullOnDelete(); // Kelompok tujuan
            $table->enum('placement_test_status', ['tidak_perlu', 'menunggu_tes', 'selesai'])->default('tidak_perlu');
            $table->decimal('placement_test_score', 5, 2)->nullable();
            $table->text('placement_test_notes')->nullable();
            $table->timestamp('registered_at')->useCurrent();
            $table->enum('status', ['menunggu', 'diproses_saw', 'ditempatkan', 'dikonfirmasi', 'menolak', 'batal'])->default('menunggu');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidate_students');
    }
};
