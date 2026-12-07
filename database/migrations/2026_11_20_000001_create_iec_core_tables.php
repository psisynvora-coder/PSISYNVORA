<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_kelas', 50); // Children, Elementary, Intermediate, Conversation
            $table->string('nama_level', 30);  // Level 1, Level 2
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->string('hari', 50);        // Senin/Rabu/Jumat atau Selasa/Kamis/Sabtu
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('deskripsi', 100);
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->constrained('jadwals')->cascadeOnDelete();
            $table->unsignedInteger('kuota')->default(13);
            $table->unsignedInteger('jumlah_siswa')->default(0);
            $table->date('periode_mulai')->nullable();
            $table->date('periode_selesai')->nullable();
            $table->string('status_periode', 30)->default('Berjalan'); // Berjalan, Selesai
            $table->string('status_ujian', 30)->default('Belum');      // Belum, Terlaksana
            $table->string('status', 30)->default('Dibuka');           // Dibuka, Penuh, Ditutup
            $table->timestamps();
        });

        Schema::create('siswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('no_whatsapp', 20);
            $table->string('jenjang_pendidikan', 30); // SD, SMP, SMA, Umum
            $table->string('riwayat_kursus', 30);     // Belum pernah, Pernah
            $table->date('tgl_daftar');
            $table->string('status', 30)->default('Menunggu');
            $table->timestamps();
        });

        Schema::create('pendaftarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->string('jenjang_pendidikan', 30);
            $table->string('riwayat_kursus', 30);
            $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
            $table->foreignId('jadwal_id')->constrained('jadwals')->cascadeOnDelete();
            $table->timestamp('tgl_daftar')->useCurrent();
            $table->string('status', 30)->default('Menunggu'); // Menunggu, Menunggu Tes, Ditempatkan
            $table->timestamps();
        });

        Schema::create('waiting_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_id')->constrained('pendaftarans')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->timestamp('tgl_masuk')->useCurrent();
            $table->integer('lama_menunggu')->default(0);
            $table->string('kesediaan_kelas_berjalan', 40)->default('Bersedia');
            $table->decimal('skor_saw', 5, 2)->nullable();
            $table->unsignedInteger('ranking')->nullable();
            $table->timestamp('waktu_hitung_saw')->nullable();
            $table->string('status', 30)->default('Menunggu'); // Menunggu, Ditempatkan, Dibatalkan
            $table->timestamps();
        });

        Schema::create('kriteria_saws', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama_kriteria', 100);
            $table->string('jenis', 20)->default('Benefit');
            $table->decimal('bobot', 4, 2);
            $table->timestamps();
        });

        Schema::create('nilai_saws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waiting_list_id')->constrained('waiting_lists')->cascadeOnDelete();
            $table->foreignId('kriteria_saw_id')->constrained('kriteria_saws')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2);
            $table->timestamps();
        });

        Schema::create('penempatan_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('waiting_list_id')->constrained('waiting_lists')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->date('tgl_penempatan');
            $table->string('status', 30)->default('Ditempatkan');
            $table->timestamps();
        });

        Schema::create('konfirmasi_keikutsertaans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penempatan_kelas_id')->constrained('penempatan_kelas')->cascadeOnDelete();
            $table->string('status_konfirmasi', 30); // Bersedia, Tidak Bersedia
            $table->timestamp('tgl_konfirmasi')->useCurrent();
            $table->timestamps();
        });

        Schema::create('notifikasis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->string('jenis_notifikasi', 40); // Pendaftaran, Antrean, Penempatan
            $table->string('judul', 120);
            $table->text('pesan');
            $table->timestamp('tanggal_kirim')->useCurrent();
            $table->boolean('status_baca')->default(false);
            $table->timestamps();
        });

        Schema::create('aturan_pembukaan_kelas', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aturan', 50)->unique();
            $table->string('nama_aturan', 120);
            $table->text('deskripsi')->nullable();
            $table->string('nilai_kondisi', 100);
            $table->timestamps();
        });

        Schema::create('evaluasi_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('aturan_id')->nullable()->constrained('aturan_pembukaan_kelas')->nullOnDelete();
            $table->timestamp('tgl_evaluasi')->useCurrent();
            $table->unsignedInteger('jumlah_calon_siswa')->default(0);
            $table->string('hasil', 40);  // Layak, Belum
            $table->string('status', 40); // Diproses, Menunggu
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('hasil_ujians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('level_id')->constrained('levels')->cascadeOnDelete();
            $table->date('tgl_ujian');
            $table->string('status_hasil', 30); // Lulus, Tidak Lulus
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('hasil_ujians');
        Schema::dropIfExists('evaluasi_kelas');
        Schema::dropIfExists('aturan_pembukaan_kelas');
        Schema::dropIfExists('notifikasis');
        Schema::dropIfExists('konfirmasi_keikutsertaans');
        Schema::dropIfExists('penempatan_kelas');
        Schema::dropIfExists('nilai_saws');
        Schema::dropIfExists('kriteria_saws');
        Schema::dropIfExists('waiting_lists');
        Schema::dropIfExists('pendaftarans');
        Schema::dropIfExists('siswas');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('jadwals');
        Schema::dropIfExists('levels');
    }
};
