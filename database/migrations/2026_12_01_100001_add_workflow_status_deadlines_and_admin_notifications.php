<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom status_alur (Single Source of Truth) & batas waktu pada pendaftarans
        Schema::table('pendaftarans', function (Blueprint $table) {
            if (!Schema::hasColumn('pendaftarans', 'status_alur')) {
                $table->string('status_alur', 40)
                    ->default('menunggu_penentuan_owner')
                    ->index()
                    ->after('status');
            }
            if (!Schema::hasColumn('pendaftarans', 'batas_waktu_pilihan_at')) {
                $table->timestamp('batas_waktu_pilihan_at')->nullable()->index()->after('status_alur');
            }
            if (!Schema::hasColumn('pendaftarans', 'pengingat_pilihan_sent_at')) {
                $table->timestamp('pengingat_pilihan_sent_at')->nullable()->after('batas_waktu_pilihan_at');
            }
            if (!Schema::hasColumn('pendaftarans', 'batas_waktu_dp_at')) {
                $table->timestamp('batas_waktu_dp_at')->nullable()->index()->after('pengingat_pilihan_sent_at');
            }
            if (!Schema::hasColumn('pendaftarans', 'alasan_pembatalan')) {
                $table->text('alasan_pembatalan')->nullable()->after('batas_waktu_dp_at');
            }
            if (!Schema::hasColumn('pendaftarans', 'sumber_dp_pembukaan_kelas')) {
                $table->boolean('sumber_dp_pembukaan_kelas')->default(false)->after('alasan_pembatalan');
            }
        });

        // 2. Penanda pembukaan kelas pada tabel kelas (pengaman klik ganda notifikasi)
        Schema::table('kelas', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas', 'opened_notified_at')) {
                $table->timestamp('opened_notified_at')->nullable()->after('owner_approved_reopen');
            }
        });

        // 3. Tabel notifikasi untuk Admin (in-app + log WhatsApp Admin dengan idempotency key)
        if (!Schema::hasTable('notifikasi_admins')) {
            Schema::create('notifikasi_admins', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
                $table->string('idempotency_key', 120)->unique();
                $table->string('jenis_notifikasi', 50)->default('pembukaan_kelas');
                $table->string('judul', 160);
                $table->text('pesan');
                $table->unsignedInteger('jumlah_peminat')->default(0);
                $table->text('daftar_siswa_json')->nullable();
                $table->boolean('status_baca')->default(false);
                $table->timestamp('tanggal_kirim')->useCurrent();
                $table->string('wa_nomor_tujuan', 25)->nullable();
                $table->string('wa_status_pengiriman', 30)->nullable();
                $table->text('wa_keterangan_kesalahan')->nullable();
                $table->timestamp('wa_sent_at')->nullable();
                $table->timestamps();
            });
        }

        // 4. Tambah pengaturan batas waktu (48 jam) ke tabel aturan_pembukaan_kelas yang sudah ada
        if (Schema::hasTable('aturan_pembukaan_kelas')) {
            $now = now();
            $defaultSettings = [
                [
                    'kode_aturan' => 'BATAS_WAKTU_PILIHAN_JAM',
                    'nama_aturan' => 'Batas Waktu Memilih Opsi A/B/C (Jam)',
                    'deskripsi' => 'Batas waktu (dalam jam) bagi siswa untuk memilih opsi jadwal ketika kelas tujuan belum dibuka.',
                    'nilai_kondisi' => '48',
                ],
                [
                    'kode_aturan' => 'BATAS_WAKTU_DP_JAM',
                    'nama_aturan' => 'Batas Waktu Pembayaran DP Setelah Kelas Dibuka (Jam)',
                    'deskripsi' => 'Batas waktu (dalam jam) bagi peminat untuk membayar DP setelah kelas dibuka oleh Owner.',
                    'nilai_kondisi' => '48',
                ],
            ];

            foreach ($defaultSettings as $setting) {
                $exists = DB::table('aturan_pembukaan_kelas')
                    ->where('kode_aturan', $setting['kode_aturan'])
                    ->exists();

                if (!$exists) {
                    DB::table('aturan_pembukaan_kelas')->insert(array_merge($setting, [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        // 5. Backfill status_alur untuk seluruh pendaftaran yang sudah ada secara deterministik
        self::runBackfill();
    }

    public static function runBackfill(): array
    {
        if (!Schema::hasTable('pendaftarans')) {
            return [];
        }

        $pendaftarans = DB::table('pendaftarans')->orderBy('id')->get();
        if ($pendaftarans->isEmpty()) {
            return [];
        }

        $hasWlType = Schema::hasColumn('waiting_lists', 'waiting_list_type');
        $hasTesTable = Schema::hasTable('tes_penempatans');
        $hasPenawaranTable = Schema::hasTable('penawaran_jadwals');
        $hasTxTable = Schema::hasTable('pembayaran_transaksis');

        $counts = [];

        foreach ($pendaftarans as $p) {
            $wl = DB::table('waiting_lists')
                ->where('pendaftaran_id', $p->id)
                ->orderByDesc('id')
                ->first();

            $penempatan = $wl
                ? DB::table('penempatan_kelas')->where('waiting_list_id', $wl->id)->orderByDesc('id')->first()
                : null;

            $konfirmasi = $penempatan
                ? DB::table('konfirmasi_keikutsertaans')->where('penempatan_kelas_id', $penempatan->id)->orderByDesc('id')->first()
                : null;

            $tes = $hasTesTable
                ? DB::table('tes_penempatans')->where('pendaftaran_id', $p->id)->orderByDesc('id')->first()
                : null;

            $latestOffer = $hasPenawaranTable
                ? DB::table('penawaran_jadwals')->where('pendaftaran_id', $p->id)->orderByDesc('id')->first()
                : null;

            $hasPendingTx = $hasTxTable && DB::table('pembayaran_transaksis')
                ->where('pendaftaran_id', $p->id)
                ->where('status', 'Menunggu Verifikasi')
                ->exists();

            $hasVerifiedTx = $hasTxTable && DB::table('pembayaran_transaksis')
                ->where('pendaftaran_id', $p->id)
                ->where('status', 'Terverifikasi')
                ->exists();

            $rawStatus = mb_strtolower(trim((string) ($p->status ?? '')));
            $rawPay = mb_strtolower(trim((string) ($p->status_pembayaran ?? '')));
            $wlType = $wl && $hasWlType ? (string) ($wl->waiting_list_type ?? '') : '';
            $wlStatus = $wl ? mb_strtolower(trim((string) ($wl->status ?? ''))) : '';
            $tesKeputusan = $tes ? mb_strtolower(trim((string) ($tes->keputusan_jadwal ?? ''))) : '';
            $offerStatus = $latestOffer ? mb_strtolower(trim((string) ($latestOffer->status_penawaran ?? ''))) : '';
            $isOwnerPlaced = !empty($p->penempatan_oleh_owner);
            $isDpVerified = in_array($rawPay, ['terverifikasi', 'lunas'], true)
                || !empty($p->verified_at)
                || $hasVerifiedTx;

            if ($konfirmasi) {
                $resolvedAlur = 'dikonfirmasi';
            } elseif ($penempatan || $wlStatus === 'ditempatkan' || $rawStatus === 'ditempatkan') {
                $resolvedAlur = 'ditempatkan';
            } elseif (
                str_contains($rawStatus, 'batal')
                || str_contains($rawStatus, 'ditutup')
                || str_contains($rawStatus, 'tidak bersedia')
                || $tesKeputusan === 'batalkan'
            ) {
                $resolvedAlur = 'dibatalkan_siswa';
            } elseif (str_contains($rawStatus, 'kedaluwarsa')) {
                $resolvedAlur = 'kedaluwarsa';
            } elseif (!$isOwnerPlaced) {
                // Aturan wajib: jika penempatan_oleh_owner = 0, WAJIB menunggu_penentuan_owner
                // (tidak boleh waiting_list meski ada baris legacy di waiting_lists).
                $resolvedAlur = 'menunggu_penentuan_owner';
            } elseif (
                $rawStatus === 'menunggu pembukaan kelas'
                || $tesKeputusan === 'tunggu_pembukaan'
                || ($wl && $wlType === 'pembukaan_kelas' && $wlStatus === 'menunggu pembukaan kelas')
            ) {
                $resolvedAlur = 'menunggu_pembukaan_kelas';
            } elseif ($isDpVerified) {
                // Aturan wajib: waiting_list HANYA untuk siswa dengan DP terverifikasi.
                $resolvedAlur = 'waiting_list';
            } elseif (
                $rawPay === 'menunggu verifikasi'
                || $hasPendingTx
                || $wlStatus === 'pembayaran menunggu verifikasi'
            ) {
                $resolvedAlur = 'menunggu_verifikasi_dp';
            } elseif (
                $rawStatus === 'menunggu keputusan siswa'
                || $offerStatus === 'menunggu respon siswa'
            ) {
                $resolvedAlur = 'penawaran_dikirim';
            } else {
                $resolvedAlur = 'menunggu_dp';
            }

            DB::table('pendaftarans')
                ->where('id', $p->id)
                ->update(['status_alur' => $resolvedAlur]);

            $counts[$resolvedAlur] = ($counts[$resolvedAlur] ?? 0) + 1;
        }

        ksort($counts);

        return $counts;
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_admins');

        if (Schema::hasTable('aturan_pembukaan_kelas')) {
            DB::table('aturan_pembukaan_kelas')
                ->whereIn('kode_aturan', ['BATAS_WAKTU_PILIHAN_JAM', 'BATAS_WAKTU_DP_JAM'])
                ->delete();
        }

        Schema::table('kelas', function (Blueprint $table) {
            if (Schema::hasColumn('kelas', 'opened_notified_at')) {
                $table->dropColumn('opened_notified_at');
            }
        });

        Schema::table('pendaftarans', function (Blueprint $table) {
            $dropCols = array_values(array_filter([
                'status_alur',
                'batas_waktu_pilihan_at',
                'pengingat_pilihan_sent_at',
                'batas_waktu_dp_at',
                'alasan_pembatalan',
                'sumber_dp_pembukaan_kelas',
            ], fn ($col) => Schema::hasColumn('pendaftarans', $col)));

            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
