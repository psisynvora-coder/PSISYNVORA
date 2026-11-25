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
        Schema::create('saw_criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique(); // C1, C2, C3
            $table->string('name'); // Lama Menunggu, Kecocokan Jadwal, Kesediaan Mengikuti Kelas Berjalan
            $table->decimal('weight', 4, 2); // 0.40, 0.35, 0.25
            $table->enum('type', ['benefit', 'cost'])->default('benefit');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('saw_criteria');
    }
};
