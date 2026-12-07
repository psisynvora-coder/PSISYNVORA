<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('siswas', function (Blueprint $table) {
            if (!Schema::hasColumn('siswas', 'whatsapp_consent')) {
                $table->boolean('whatsapp_consent')->default(false)->after('no_whatsapp');
            }
            if (!Schema::hasColumn('siswas', 'whatsapp_consent_at')) {
                $table->timestamp('whatsapp_consent_at')->nullable()->after('whatsapp_consent');
            }
            if (!Schema::hasColumn('siswas', 'whatsapp_consent_revoked_at')) {
                $table->timestamp('whatsapp_consent_revoked_at')->nullable()->after('whatsapp_consent_at');
            }
        });

        if (!Schema::hasTable('whatsapp_notifications')) {
            Schema::create('whatsapp_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
                $table->foreignId('pendaftaran_id')->nullable()->constrained('pendaftarans')->nullOnDelete();
                $table->string('idempotency_key', 120)->unique();
                $table->string('nomor_tujuan', 25);
                $table->string('jenis_notifikasi', 40); // penempatan_kelas | konfirmasi_keikutsertaan
                $table->string('template_name', 100)->nullable();
                $table->text('isi_pesan');
                $table->string('meta_message_id', 120)->nullable()->index();
                $table->string('status_pengiriman', 30)->default('Antrean');
                $table->text('keterangan_kesalahan')->nullable();
                $table->unsignedSmallInteger('attempt_count')->default(0);
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('whatsapp_notifications');

        Schema::table('siswas', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'whatsapp_consent',
                'whatsapp_consent_at',
                'whatsapp_consent_revoked_at',
            ], fn ($col) => Schema::hasColumn('siswas', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
