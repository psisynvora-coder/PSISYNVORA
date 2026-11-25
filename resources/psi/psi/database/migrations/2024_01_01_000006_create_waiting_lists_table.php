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
        Schema::create('waiting_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_student_id')->unique()->constrained('candidate_students')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->foreignId('schedule_slot_id')->constrained('schedule_slots')->cascadeOnDelete();
            $table->unsignedInteger('queue_number')->default(1);
            $table->enum('status', ['menunggu', 'diproses_saw', 'ditempatkan', 'selesai', 'batal'])->default('menunggu');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['level_id', 'schedule_slot_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waiting_lists');
    }
};
