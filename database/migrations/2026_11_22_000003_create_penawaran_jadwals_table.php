<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('penawaran_jadwals')) {
            Schema::create('penawaran_jadwals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedSmallInteger('urutan_penawaran')->default(1);
                $table->string('status_penawaran', 40)->default('Menunggu Respons Siswa');
                $table->string('status_pengajuan', 40)->nullable();
                $table->text('alasan_penolakan')->nullable();
                $table->string('alternatif_hari', 60)->nullable();
                $table->string('alternatif_waktu', 60)->nullable();
                $table->timestamp('offered_at')->useCurrent();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('penawaran_jadwals');
    }
};
