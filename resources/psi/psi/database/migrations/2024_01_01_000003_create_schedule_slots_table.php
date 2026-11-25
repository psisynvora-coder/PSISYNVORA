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
        Schema::create('schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->string('days_code'); // SEN_RAB_JUM atau SEL_KAM_SAB
            $table->string('days'); // Senin, Rabu, Jumat atau Selasa, Kamis, Sabtu
            $table->string('time_start', 10); // 15.00
            $table->string('time_end', 10); // 16.30
            $table->string('label'); // e.g. Sen/Rab/Jum 15.00–16.30
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_slots');
    }
};
