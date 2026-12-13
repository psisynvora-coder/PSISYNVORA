<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('chat_pesans')) {
            return;
        }

        Schema::create('chat_pesans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('pendaftaran_id')->nullable()->constrained('pendaftarans')->nullOnDelete();
            $table->foreignId('pengirim_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pengirim_role', 20); // Owner, Siswa
            $table->string('topik', 60)->default('Pendaftaran');
            $table->text('pesan');
            $table->boolean('kirim_whatsapp')->default(false);
            $table->string('wa_nomor_tujuan', 30)->nullable();
            $table->string('wa_status', 30)->default('Tidak Dikirim'); // Tidak Dikirim, Terkirim, Gagal, Dilewati
            $table->string('wa_message_id', 120)->nullable();
            $table->text('wa_error')->nullable();
            $table->timestamp('wa_sent_at')->nullable();
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();

            $table->index(['siswa_id', 'created_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('chat_pesans');
    }
};
