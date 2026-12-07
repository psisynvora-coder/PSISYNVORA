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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Children, Elementary, Intermediate, Conversation
            $table->string('code')->unique(); // CHILDREN, ELEMENTARY, INTERMEDIATE, CONVERSATION
            $table->text('description')->nullable();
            $table->string('target_audience')->nullable(); // e.g. Siswa SD, SMP/SMA, dsb.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
