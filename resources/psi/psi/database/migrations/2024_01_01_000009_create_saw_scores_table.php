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
        Schema::create('saw_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saw_calculation_id')->constrained('saw_calculations')->cascadeOnDelete();
            $table->foreignId('candidate_student_id')->constrained('candidate_students')->cascadeOnDelete();
            
            // Nilai mentah (kriteria)
            $table->decimal('c1_raw', 8, 2)->default(0); // Lama menunggu (hari)
            $table->decimal('c2_raw', 8, 2)->default(0); // Kecocokan jadwal (persen/skor)
            $table->decimal('c3_raw', 8, 2)->default(0); // Kesediaan mengikuti kelas berjalan (skor)
            
            // Nilai ternormalisasi (R)
            $table->decimal('c1_normalized', 8, 4)->default(0);
            $table->decimal('c2_normalized', 8, 4)->default(0);
            $table->decimal('c3_normalized', 8, 4)->default(0);
            
            // Skor Preferensi Akhir (V) dan Peringkat
            $table->decimal('final_score', 8, 4)->default(0);
            $table->unsignedInteger('rank')->default(1);
            $table->timestamps();

            $table->index(['saw_calculation_id', 'rank']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saw_scores');
    }
};
