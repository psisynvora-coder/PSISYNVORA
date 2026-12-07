<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('qris_settings')) {
            Schema::create('qris_settings', function (Blueprint $table) {
                $table->id();
                $table->string('image_path')->nullable();
                $table->boolean('is_active')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('qris_settings');
    }
};
