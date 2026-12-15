<?php

namespace App\Services;

use App\Jobs\SendAdminWhatsAppNotificationJob;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotifikasiAdmin;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Models\WhatsappNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Throwable;

class WhatsAppService
{
    public function isConfigured(): bool
    {
        $token = config('whatsapp.fonnte_token');

        return !empty($token);
    }

    public function integrationStatusLabel(): string
    {
        return $this->isConfigured() ? 'Terkonfigurasi' : 'Belum Dikonfigurasi';
    }

    /**
     * Normalizes Indonesian WhatsApp numbers (08xxx / +628xxx / 8xxx) to international 628xxx format.
     */
    public function normalizeIndonesianPhone(?string $raw): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '08')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        if (!preg_match('/^628[0-9]{7,13}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    public function buildPlacementMessage(
        string $namaSiswa,
        string $jenisKelas,
        string $level,
        string $jadwal,
        ?bool $isInitialScheduleMatch = null,
        ?string $linkPenawaran = null,
        ?string $jenjangPendidikan = null
    ): string {
        $tautan = $linkPenawaran ?: route('siswa.penawaran-jadwal');

        if ($isInitialScheduleMatch === true) {
            $header = 'Kami dari Synvora IEC ingin menawarkan jadwal kelas berikut (jadwal pilihan awal Anda tersedia):';
            $arahan = 'Silakan login ke website Synvora IEC melalui menu Penawaran Jadwal untuk melihat dan mengonfirmasi penawaran tersebut sebelum melanjutkan pembayaran DP:';
        } elseif ($isInitialScheduleMatch === false) {
            $header = 'Jadwal pilihan awal Anda belum tersedia. Kami dari Synvora IEC menawarkan jadwal alternatif berikut:';
            $arahan = 'Silakan login ke website Synvora IEC melalui menu Penawaran Jadwal untuk memilih Opsi A (terima jadwal alternatif), Opsi B (menunggu kelas jadwal awal dibuka), atau Opsi C (batalkan pendaftaran):';
        } else {
            $header = 'Kami dari Synvora IEC ingin menawarkan jadwal kelas berikut:';
            $arahan = 'Silakan login ke website Synvora IEC melalui menu Penawaran Jadwal untuk melihat dan mengonfirmasi penawaran tersebut:';
        }

        $jenjangLine = !empty($jenjangPendidikan) ? "Jenjang: {$jenjangPendidikan}\n" : '';

        return "Halo {$namaSiswa},\n\n"
            . "{$header}\n\n"
            . "Jenis Kelas: {$jenisKelas}\n"
            . "Level: {$level}\n"
            . $jenjangLine
            . "Jadwal: {$jadwal}\n"
            . "Batas Konfirmasi: 2 hari (48 jam)\n\n"
            . "{$arahan}\n"
            . "{$tautan}\n\n"
            . "Catatan: Konfirmasi hanya dapat dilakukan melalui website IEC. Jika tidak ada balasan/konfirmasi dalam 2 hari (48 jam), Anda dianggap tidak mengikuti kelas tersebut.\n\n"
            . 'Terima kasih.';
    }

    public function buildConfirmationMessage(string $namaSiswa): string
    {
        return "Halo {$namaSiswa},\n\n"
            . "IEC meminta konfirmasi keikutsertaan Anda pada kelas yang telah ditentukan.\n\n"
            . "Silakan login ke akun IEC untuk memberikan konfirmasi keikutsertaan.\n\n"
            . "Terima kasih.";
    }

    /**
     * Notification 1: Penempatan Kelas / Penawaran Jadwal (when Owner sends offer or assigns placement).
     * Protected by active student consent + idempotency key.
     */
    public function queuePlacementNotification(Pendaftaran $pendaftaran, ?int $penawaranJadwalId = null): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal', 'tesPenempatan']);
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        $offer = $penawaranJadwalId !== null && Schema::hasTable('penawaran_jadwals')
            ? \App\Models\PenawaranJadwal::with(['kelas.level', 'kelas.jadwal'])->find($penawaranJadwalId)
            : null;

        if ($penawaranJadwalId !== null) {
            if (!$offer || !$offer->kelas) {
                return null;
            }
            $kelas = $offer->kelas;
        } else {
            if (!$pendaftaran->penempatan_oleh_owner || !$pendaftaran->kelas_id || !$pendaftaran->level_id) {
                return null;
            }
            $kelas = $pendaftaran->kelas;
        }

        $idempotencyKey = $penawaranJadwalId !== null
            ? 'penempatan:penawaran:' . $penawaranJadwalId
            : 'penempatan:pendaftaran:' . $pendaftaran->id;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            // Do not auto-resend on subsequent Owner edits or reloads (prevents duplicate spam)
            return $existing;
        }

        $level = ($kelas && $kelas->level)
            ? $kelas->level
            : $pendaftaran->level;
        $jadwal = ($kelas && $kelas->jadwal)
            ? $kelas->jadwal
            : $pendaftaran->jadwal;

        $jenisKelas = $level ? $level->jenis_kelas : '-';
        $namaLevel = $level ? $level->nama_level : '-';
        $jadwalText = $jadwal
            ? $jadwal->hari . ' (' . substr((string) $jadwal->jam_mulai, 0, 5) . '–' . substr((string) $jadwal->jam_selesai, 0, 5) . ' WITA)'
            : '-';

        $isInitialScheduleMatch = null;
        if ($penawaranJadwalId !== null && $jadwal) {
            $jadwalAwalId = ($pendaftaran->tesPenempatan && $pendaftaran->tesPenempatan->jadwal_awal_id)
                ? (int) $pendaftaran->tesPenempatan->jadwal_awal_id
                : (int) $pendaftaran->jadwal_id;
            if ($jadwalAwalId > 0) {
                $isInitialScheduleMatch = ((int) $jadwal->id === $jadwalAwalId);
            }
        }

        $pesan = $this->buildPlacementMessage(
            $siswa->nama,
            $jenisKelas,
            $namaLevel,
            $jadwalText,
            $isInitialScheduleMatch,
            route('siswa.penawaran-jadwal'),
            $pendaftaran->jenjang_pendidikan ?: $siswa->jenjang_pendidikan
        );
        $templateName = config('whatsapp.templates.penempatan_kelas') ?: null;

        return $this->dispatchLoggedNotification(
            $siswa,
            $pendaftaran,
            $idempotencyKey,
            WhatsappNotification::TYPE_PENEMPATAN,
            $pesan,
            $templateName
        );
    }

    /**
     * Notification 2: Konfirmasi Keikutsertaan (ONLY when student enters confirmation stage).
     * Protected by active student consent + idempotency key per penempatan_kelas_id.
     */
    public function queueConfirmationNotification(Pendaftaran $pendaftaran, int $penempatanKelasId): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing('siswa');
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        $idempotencyKey = 'konfirmasi:penempatan:' . $penempatanKelasId;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $pesan = $this->buildConfirmationMessage($siswa->nama);
        $templateName = config('whatsapp.templates.konfirmasi_keikutsertaan') ?: null;
        $nomorTujuan = $this->normalizeIndonesianPhone($siswa->no_whatsapp);

        // TC-047: Jika siswa belum memberi izin atau sudah mencabut izin, jangan kirim ke Meta;
        // catat satu baris berstatus 'Dilewati' dengan idempotency key yang sama.
        if (!$siswa->hasActiveWhatsappConsent()) {
            $alasan = $siswa->whatsapp_consent_revoked_at
                ? 'Dilewati karena siswa telah mencabut persetujuan notifikasi WhatsApp.'
                : 'Dilewati karena siswa belum memberikan persetujuan notifikasi WhatsApp.';

            return WhatsappNotification::create([
                'siswa_id' => $siswa->id,
                'pendaftaran_id' => $pendaftaran->id,
                'idempotency_key' => $idempotencyKey,
                'nomor_tujuan' => $nomorTujuan ?: (string) ($siswa->no_whatsapp ?? '-'),
                'jenis_notifikasi' => WhatsappNotification::TYPE_KONFIRMASI,
                'template_name' => $templateName,
                'isi_pesan' => $pesan,
                'status_pengiriman' => WhatsappNotification::STATUS_DILEWATI,
                'keterangan_kesalahan' => $alasan,
            ])->fresh();
        }

        if (!$nomorTujuan) {
            return null;
        }

        $record = WhatsappNotification::create([
            'siswa_id' => $siswa->id,
            'pendaftaran_id' => $pendaftaran->id,
            'idempotency_key' => $idempotencyKey,
            'nomor_tujuan' => $nomorTujuan,
            'jenis_notifikasi' => WhatsappNotification::TYPE_KONFIRMASI,
            'template_name' => $templateName,
            'isi_pesan' => $pesan,
            'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
        ]);

        SendWhatsAppNotificationJob::dispatch($record->id);

        return $record->fresh();
    }

    /**
     * Executes delivery via Fonnte WhatsApp API.
     * Never logs secrets/tokens and never fakes delivery when unconfigured.
     */
    public function sendNotification(WhatsappNotification $record): WhatsappNotification
    {
        if (!in_array($record->jenis_notifikasi, WhatsappNotification::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('Jenis notifikasi WhatsApp tidak diizinkan.');
        }

        // Prevent duplicate sends for already-delivered or skipped notifications
        if (in_array($record->status_pengiriman, [
            WhatsappNotification::STATUS_TERKIRIM,
            WhatsappNotification::STATUS_DITERIMA,
            WhatsappNotification::STATUS_DIBACA,
            WhatsappNotification::STATUS_DILEWATI,
        ], true)) {
            return $record;
        }

        $record->loadMissing('siswa');
        if (!$record->siswa || !$record->siswa->hasActiveWhatsappConsent()) {
            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_DILEWATI,
                'keterangan_kesalahan' => 'Dilewati karena siswa tidak menyetujui atau telah mencabut persetujuan notifikasi WhatsApp.',
            ]);
            return $record->fresh();
        }

        // Selalu ambil nomor WhatsApp terbaru dari tabel siswas agar perubahan nomor langsung berlaku
        $latestPhoneRaw = !empty($record->siswa->no_whatsapp) ? $record->siswa->no_whatsapp : $record->nomor_tujuan;
        $normalizedPhone = $this->normalizeIndonesianPhone($latestPhoneRaw);
        if (!$normalizedPhone) {
            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => 'Nomor WhatsApp tujuan tidak valid.',
            ]);
            return $record->fresh();
        }

        $record->update([
            'nomor_tujuan' => $normalizedPhone,
            'status_pengiriman' => WhatsappNotification::STATUS_DIPROSES,
            'attempt_count' => $record->attempt_count + 1,
            'keterangan_kesalahan' => null,
        ]);

        $fonnteToken = (string) config('whatsapp.fonnte_token', '');
        if ($fonnteToken === '') {
            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => 'Integrasi Fonnte belum dikonfigurasi (FONNTE_TOKEN kosong).',
            ]);
            return $record->fresh();
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $fonnteToken,
            ])
                ->asForm()
                ->timeout((int) config('whatsapp.timeout', 15))
                ->post('https://api.fonnte.com/send', [
                    'target' => $normalizedPhone,
                    'message' => $record->isi_pesan,
                ]);

            $responseData = $response->json() ?? [];
            $isSent = $response->successful() && (data_get($responseData, 'status') !== false);

            if ($isSent) {
                $fonnteMessageId = data_get($responseData, 'id.0')
                    ?? data_get($responseData, 'data.id.0')
                    ?? null;

                $record->update([
                    'meta_message_id' => $fonnteMessageId ? (string) $fonnteMessageId : $record->meta_message_id,
                    'status_pengiriman' => WhatsappNotification::STATUS_TERKIRIM,
                    'keterangan_kesalahan' => null,
                    'sent_at' => now(),
                ]);

                return $record->fresh();
            }

            $apiError = data_get($responseData, 'reason')
                ?: data_get($responseData, 'message')
                ?: ('Fonnte API HTTP ' . $response->status());

            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => mb_substr((string) $apiError, 0, 500),
            ]);

            Log::warning('Fonnte WhatsApp delivery failed', [
                'whatsapp_notification_id' => $record->id,
                'jenis_notifikasi' => $record->jenis_notifikasi,
                'http_status' => $response->status(),
                'reason' => $apiError,
            ]);
        } catch (Throwable $e) {
            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => mb_substr('Gagal terhubung ke Fonnte API: ' . $e->getMessage(), 0, 500),
            ]);

            Log::error('Fonnte WhatsApp exception', [
                'whatsapp_notification_id' => $record->id,
                'jenis_notifikasi' => $record->jenis_notifikasi,
            ]);
        }

        return $record->fresh();
    }

    /**
     * Safe manual retry by Admin — strictly only for Failed notifications with active consent.
     */
    public function retryFailedNotification(WhatsappNotification $record): WhatsappNotification
    {
        if ($record->status_pengiriman !== WhatsappNotification::STATUS_GAGAL) {
            throw new InvalidArgumentException('Hanya notifikasi berstatus Gagal yang dapat dikirim ulang.');
        }

        $record->loadMissing('siswa');
        if (!$record->siswa || !$record->siswa->hasActiveWhatsappConsent()) {
            throw new InvalidArgumentException('Siswa tidak memiliki persetujuan aktif untuk menerima notifikasi WhatsApp.');
        }

        $latestNormalized = $this->normalizeIndonesianPhone($record->siswa->no_whatsapp);
        if (!$latestNormalized) {
            throw new InvalidArgumentException('Format nomor WhatsApp siswa saat ini tidak valid. Minta siswa memperbarui nomor terlebih dahulu.');
        }

        $record->update([
            'nomor_tujuan' => $latestNormalized,
            'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
            'keterangan_kesalahan' => null,
        ]);

        SendWhatsAppNotificationJob::dispatch($record->id);

        return $record->fresh();
    }

    /**
     * Notification: Hasil Tes & Jadwal Alternatif (ONLY when Owner confirms test and preferred schedule is unavailable).
     * Idempotent per TesPenempatan; respects student consent and never claims delivery without API response.
     */
    public function queueAlternativeScheduleOfferNotification(Pendaftaran $pendaftaran, \App\Models\TesPenempatan $tes): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'jadwal']);
        $tes->loadMissing(['level', 'jadwalAwal']);
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        $idempotencyKey = 'penawaran_alternatif:tes:' . $tes->id;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $jenisKelas = $tes->level ? $tes->level->jenis_kelas : '-';
        $namaLevel = $tes->level ? $tes->level->nama_level : '-';
        $jadwalAwal = $tes->jadwalAwal
            ? $tes->jadwalAwal->deskripsi
            : ($pendaftaran->jadwal ? $pendaftaran->jadwal->deskripsi : '-');
        $nilaiText = $tes->total_nilai !== null ? number_format((float) $tes->total_nilai, 0) : '-';
        $linkPenawaran = route('siswa.penawaran-jadwal');

        $pesan = "Halo {$siswa->nama},\n\n"
            . "Hasil tes penempatan Anda telah dikonfirmasi oleh Owner IEC:\n"
            . "• Nilai Tes: {$nilaiText}\n"
            . "• Kategori Kelas: {$jenisKelas}\n"
            . "• Level: {$namaLevel}\n\n"
            . "Jadwal pilihan awal Anda ({$jadwalAwal}) saat ini {$tes->status_jadwal_awal}.\n"
            . "Silakan login ke website IEC pada menu Penawaran Jadwal untuk melakukan konfirmasi dan memilih Opsi A (jadwal alternatif), Opsi B (menunggu pembukaan kelas), atau Opsi C (batalkan pendaftaran):\n"
            . "{$linkPenawaran}\n\n"
            . "Catatan: Pemilihan opsi dan konfirmasi hanya dilakukan melalui website IEC. Pesan WhatsApp ini hanya bersifat pemberitahuan.\n\n"
            . "Terima kasih.";

        return $this->dispatchLoggedNotification($siswa, $pendaftaran, $idempotencyKey, WhatsappNotification::TYPE_PENEMPATAN, $pesan);
    }

    /**
     * Notification: Jadwal Waiting List Dibuka (when Owner officially opens a class matching waiting list students).
     * Strictly idempotent per (kelas_id, pendaftaran_id) unless $customKeySuffix is supplied (e.g. Admin resend).
     */
    public function queueClassOpenedNotification(
        Pendaftaran $pendaftaran,
        \App\Models\Kelas $kelas,
        ?string $customKeySuffix = null
    ): ?WhatsappNotification {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing('siswa');
        $kelas->loadMissing(['level', 'jadwal']);
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        $idempotencyKey = 'kelas_dibuka:kelas:' . $kelas->id . ':pendaftaran:' . $pendaftaran->id
            . ($customKeySuffix ? ':' . $customKeySuffix : '');
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $jenisKelas = $kelas->level ? $kelas->level->jenis_kelas : '-';
        $namaLevel = $kelas->level ? $kelas->level->nama_level : '-';
        $hari = $kelas->jadwal ? $kelas->jadwal->hari : '-';
        $jam = $kelas->jadwal
            ? substr((string) $kelas->jadwal->jam_mulai, 0, 5) . '–' . substr((string) $kelas->jadwal->jam_selesai, 0, 5) . ' WITA'
            : '-';
        $linkPembayaran = route('siswa.pembayaran');
        $batasText = $pendaftaran->batas_waktu_dp_at
            ? "\n• Batas waktu bayar DP: " . $pendaftaran->batas_waktu_dp_at->format('d M Y, H.i') . ' WITA'
            : '';

        $pesan = "Halo {$siswa->nama},\n\n"
            . "Kabar baik! Kelas yang Anda tunggu telah resmi dibuka di IEC:\n"
            . "• Kelas: {$jenisKelas} {$namaLevel}\n"
            . "• Hari: {$hari}\n"
            . "• Jam: {$jam}{$batasText}\n\n"
            . "Silakan login ke akun IEC Anda dan lakukan pembayaran DP agar segera masuk antrean penempatan kelas:\n"
            . "{$linkPembayaran}\n\n"
            . "Terima kasih.";

        return $this->dispatchLoggedNotification($siswa, $pendaftaran, $idempotencyKey, WhatsappNotification::TYPE_KONFIRMASI, $pesan);
    }

    /**
     * Pengingat WhatsApp sebelum batas waktu memilih opsi A/B/C habis (<= 12 jam).
     * Idempotent per pendaftaran sehingga hanya dikirim 1 kali.
     */
    public function queueChoiceDeadlineReminderNotification(Pendaftaran $pendaftaran): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $siswa = $pendaftaran->siswa;
        if (!$siswa) {
            return null;
        }

        $idempotencyKey = 'pengingat_pilihan:pendaftaran:' . $pendaftaran->id;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $namaKelas = $pendaftaran->level ? trim($pendaftaran->level->jenis_kelas . ' ' . $pendaftaran->level->nama_level) : 'Kelas IEC';
        $batasText = $pendaftaran->batas_waktu_pilihan_at
            ? $pendaftaran->batas_waktu_pilihan_at->format('d M Y, H.i') . ' WITA'
            : 'segera';
        $linkPenawaran = route('siswa.penawaran-jadwal');

        $pesan = "Halo {$siswa->nama},\n\n"
            . "Pengingat: batas waktu memilih opsi jadwal untuk {$namaKelas} akan habis pada {$batasText}.\n\n"
            . "Silakan buka halaman Penawaran Jadwal untuk memilih jadwal aktif lain, menunggu kelas dibuka, atau membatalkan pendaftaran:\n"
            . "{$linkPenawaran}\n\n"
            . "Terima kasih.";

        return $this->dispatchLoggedNotification($siswa, $pendaftaran, $idempotencyKey, WhatsappNotification::TYPE_PENEMPATAN, $pesan);
    }

    /**
     * Notifikasi untuk Admin (in-app + WhatsApp via queue jika nomor Admin tersedia)
     * saat Owner membuka kelompok kelas. Idempotent per (kelas_id, admin_user_id).
     */
    public function notifyAdminsClassOpened(\App\Models\Kelas $kelas, array $peminatNames = []): int
    {
        if (!Schema::hasTable('notifikasi_admins')) {
            return 0;
        }

        $kelas->loadMissing(['level', 'jadwal']);
        $namaKelas = $kelas->level ? trim($kelas->level->jenis_kelas . ' ' . $kelas->level->nama_level) : 'Kelas #' . $kelas->id;
        $jadwalText = $kelas->jadwal ? $kelas->jadwal->deskripsi : '-';
        $jumlahPeminat = count($peminatNames);
        $daftarText = $jumlahPeminat > 0 ? implode(', ', $peminatNames) : 'Belum ada peminat tercatat';

        $judul = "Kelas {$namaKelas} {$jadwalText} sudah dibuka oleh Owner";
        $pesan = "Kelas {$namaKelas} ({$jadwalText}) sudah dibuka oleh Owner IEC. "
            . "Jumlah peminat: {$jumlahPeminat} siswa ({$daftarText}).";

        $admins = User::role('Admin')->get();
        $created = 0;

        foreach ($admins as $admin) {
            $idempotencyKey = 'admin_kelas_dibuka:kelas:' . $kelas->id . ':admin:' . $admin->id;
            if (NotifikasiAdmin::where('idempotency_key', $idempotencyKey)->exists()) {
                continue;
            }

            $normalizedAdminPhone = $this->normalizeIndonesianPhone($admin->no_whatsapp);
            $waStatus = $normalizedAdminPhone
                ? ($this->isConfigured() ? WhatsappNotification::STATUS_ANTREAN : WhatsappNotification::STATUS_GAGAL)
                : WhatsappNotification::STATUS_DILEWATI;
            $waError = !$normalizedAdminPhone
                ? 'Nomor WhatsApp Admin belum diisi atau tidak valid.'
                : ($this->isConfigured() ? null : 'Konfigurasi gateway WhatsApp belum diatur.');

            $notif = NotifikasiAdmin::create([
                'user_id' => $admin->id,
                'kelas_id' => $kelas->id,
                'idempotency_key' => $idempotencyKey,
                'jenis_notifikasi' => 'pembukaan_kelas',
                'judul' => $judul,
                'pesan' => $pesan,
                'jumlah_peminat' => $jumlahPeminat,
                'daftar_siswa_json' => json_encode(array_values($peminatNames), JSON_UNESCAPED_UNICODE),
                'status_baca' => false,
                'tanggal_kirim' => now(),
                'wa_nomor_tujuan' => $normalizedAdminPhone,
                'wa_status_pengiriman' => $waStatus,
                'wa_keterangan_kesalahan' => $waError,
            ]);

            if ($normalizedAdminPhone && $this->isConfigured()) {
                try {
                    SendAdminWhatsAppNotificationJob::dispatch($notif->id);
                } catch (Throwable $e) {
                    $notif->update([
                        'wa_status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                        'wa_keterangan_kesalahan' => mb_substr('Gagal menjadwalkan WA Admin: ' . $e->getMessage(), 0, 500),
                    ]);
                }
            }

            $created++;
        }

        return $created;
    }

    public function deliverAdminNotification(NotifikasiAdmin $record): NotifikasiAdmin
    {
        if (in_array($record->wa_status_pengiriman, [
            WhatsappNotification::STATUS_TERKIRIM,
            WhatsappNotification::STATUS_DILEWATI,
        ], true)) {
            return $record;
        }

        $normalizedPhone = $this->normalizeIndonesianPhone($record->wa_nomor_tujuan);
        if (!$normalizedPhone) {
            $record->update([
                'wa_status_pengiriman' => WhatsappNotification::STATUS_DILEWATI,
                'wa_keterangan_kesalahan' => 'Nomor WhatsApp Admin belum diisi atau tidak valid.',
            ]);

            return $record->fresh();
        }

        $fonnteToken = (string) config('whatsapp.fonnte_token', '');
        if ($fonnteToken === '') {
            $record->update([
                'wa_status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'wa_keterangan_kesalahan' => 'Integrasi Fonnte belum dikonfigurasi (FONNTE_TOKEN kosong).',
            ]);

            return $record->fresh();
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $fonnteToken,
            ])
                ->asForm()
                ->timeout((int) config('whatsapp.timeout', 15))
                ->post('https://api.fonnte.com/send', [
                    'target' => $normalizedPhone,
                    'message' => $record->pesan,
                ]);

            $responseData = $response->json() ?? [];
            $isSent = $response->successful() && (data_get($responseData, 'status') !== false);

            if ($isSent) {
                $record->update([
                    'wa_status_pengiriman' => WhatsappNotification::STATUS_TERKIRIM,
                    'wa_keterangan_kesalahan' => null,
                    'wa_sent_at' => now(),
                ]);

                return $record->fresh();
            }

            $apiError = data_get($responseData, 'reason')
                ?: data_get($responseData, 'message')
                ?: ('Fonnte API HTTP ' . $response->status());

            $record->update([
                'wa_status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'wa_keterangan_kesalahan' => mb_substr((string) $apiError, 0, 500),
            ]);
        } catch (Throwable $e) {
            $record->update([
                'wa_status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'wa_keterangan_kesalahan' => mb_substr('Gagal terhubung ke Fonnte API: ' . $e->getMessage(), 0, 500),
            ]);
        }

        return $record->fresh();
    }

    /**
     * Sends a direct Owner-to-Student chat message via Fonnte WhatsApp API.
     * Always reports accurate delivery status: never claims success when unconfigured,
     * disconnected, or when Fonnte returns status=false / non-2xx.
     *
     * @return array{status: string, nomor_tujuan: ?string, message_id: ?string, error: ?string, sent_at: ?\Illuminate\Support\Carbon}
     */
    public function sendChatMessageViaFonnte(\App\Models\Siswa $siswa, string $pesan, string $topik = 'Pendaftaran'): array
    {
        $normalizedPhone = $this->normalizeIndonesianPhone($siswa->no_whatsapp);

        if (!$siswa->hasActiveWhatsappConsent()) {
            $alasan = $siswa->whatsapp_consent_revoked_at
                ? 'Dilewati karena siswa telah mencabut persetujuan notifikasi WhatsApp.'
                : 'Dilewati karena siswa belum memberikan persetujuan notifikasi WhatsApp.';

            return [
                'status' => \App\Models\ChatPesan::WA_DILEWATI,
                'nomor_tujuan' => $normalizedPhone ?: (string) ($siswa->no_whatsapp ?? '-'),
                'message_id' => null,
                'error' => $alasan,
                'sent_at' => null,
            ];
        }

        if (!$normalizedPhone) {
            return [
                'status' => \App\Models\ChatPesan::WA_GAGAL,
                'nomor_tujuan' => (string) ($siswa->no_whatsapp ?? '-'),
                'message_id' => null,
                'error' => 'Format nomor WhatsApp siswa tidak valid.',
                'sent_at' => null,
            ];
        }

        $fonnteToken = (string) (config('whatsapp.fonnte_token') ?: env('FONNTE_TOKEN', ''));
        if ($fonnteToken === '') {
            return [
                'status' => \App\Models\ChatPesan::WA_GAGAL,
                'nomor_tujuan' => $normalizedPhone,
                'message_id' => null,
                'error' => 'Integrasi Fonnte belum dikonfigurasi (FONNTE_TOKEN kosong). Pesan hanya tersimpan pada chat internal.',
                'sent_at' => null,
            ];
        }

        $waBody = "Halo {$siswa->nama},\n"
            . "Pesan dari Owner IEC ({$topik}):\n\n"
            . trim($pesan) . "\n\n"
            . "Anda juga dapat membalas pesan ini melalui portal siswa IEC.";

        try {
            $response = Http::withHeaders([
                'Authorization' => $fonnteToken,
            ])
                ->asForm()
                ->timeout((int) config('whatsapp.timeout', 15))
                ->post('https://api.fonnte.com/send', [
                    'target' => $normalizedPhone,
                    'message' => $waBody,
                ]);

            $responseData = $response->json() ?? [];
            $isSent = $response->successful() && (data_get($responseData, 'status') === true);

            if ($isSent) {
                $fonnteMessageId = data_get($responseData, 'id.0')
                    ?? data_get($responseData, 'data.id.0')
                    ?? null;

                return [
                    'status' => \App\Models\ChatPesan::WA_TERKIRIM,
                    'nomor_tujuan' => $normalizedPhone,
                    'message_id' => $fonnteMessageId ? (string) $fonnteMessageId : null,
                    'error' => null,
                    'sent_at' => now(),
                ];
            }

            $apiError = data_get($responseData, 'reason')
                ?: data_get($responseData, 'message')
                ?: ('Fonnte API gagal (HTTP ' . $response->status() . ').');

            return [
                'status' => \App\Models\ChatPesan::WA_GAGAL,
                'nomor_tujuan' => $normalizedPhone,
                'message_id' => null,
                'error' => mb_substr((string) $apiError, 0, 500),
                'sent_at' => null,
            ];
        } catch (Throwable $e) {
            Log::error('Fonnte WhatsApp chat delivery exception', [
                'siswa_id' => $siswa->id,
                'topik' => $topik,
            ]);

            return [
                'status' => \App\Models\ChatPesan::WA_GAGAL,
                'nomor_tujuan' => $normalizedPhone,
                'message_id' => null,
                'error' => mb_substr('Gagal terhubung ke Fonnte API: ' . $e->getMessage(), 0, 500),
                'sent_at' => null,
            ];
        }
    }


   
/*
 * Pemberitahuan WhatsApp ketika Owner membuka / memperpanjang periode konfirmasi 48 jam.
 * Bersifat pemberitahuan saja; konfirmasi kembali dilakukan melalui website IEC.
 */
    public function queueOptionBConfirmationPeriodNotification(
        Pendaftaran $pendaftaran,
        \App\Models\PeriodePembukaanKelas $periode,
        int $extensionNumber = 0
    ): ?WhatsappNotification {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $periode->loadMissing(['level', 'jadwal']);
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        $idempotencyKey = 'konfirmasi_periode_48j:periode:' . $periode->id . ':pendaftaran:' . $pendaftaran->id
            . ($extensionNumber > 0 ? ':ext:' . $extensionNumber : '');
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $level = $periode->level ?: $pendaftaran->level;
        $jadwal = $periode->jadwal ?: $pendaftaran->jadwal;
        $jenisKelas = $level ? $level->jenis_kelas : '-';
        $namaLevel = $level ? $level->nama_level : '-';
        $jadwalText = $jadwal ? $jadwal->deskripsi : '-';
        $batasText = $periode->batas_akhir_at
            ? $periode->batas_akhir_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA'
            : '48 jam';
        $linkPenawaran = route('siswa.penawaran-jadwal');

        $pesan = "Halo {$siswa->nama},\n\n"
            . "Kelas yang Anda tunggu (Daftar Minat / Opsi B) kini dibuka untuk tahap konfirmasi kembali (48 jam):\n"
            . "• Jenis Kelas: {$jenisKelas}\n"
            . "• Level: {$namaLevel}\n"
            . "• Jadwal: {$jadwalText}\n"
            . "• Batas Konfirmasi & Pembayaran DP: {$batasText}\n\n"
            . "Silakan login ke website IEC pada menu Penawaran Jadwal untuk melakukan konfirmasi kembali sebelum melanjutkan pembayaran DP:\n"
            . "{$linkPenawaran}\n\n"
            . "Catatan: Konfirmasi hanya dilakukan melalui website IEC.\n\n"
            . 'Terima kasih.';

        return $this->dispatchLoggedNotification(
            $siswa,
            $pendaftaran,
            $idempotencyKey,
            WhatsappNotification::TYPE_KONFIRMASI,
            $pesan
        );
    }

    /**
     * Notifikasi WA Pembayaran DP setelah siswa menyetujui penawaran jadwal.
     * Mencantumkan batas waktu 2 hari (48 jam); bila melewati batas tanpa konfirmasi/DP,
     * pendaftaran dianggap tidak mengikuti kelas tersebut.
     */
    public function queueDpPaymentNotification(Pendaftaran $pendaftaran): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal']);
        $siswa = $pendaftaran->siswa;
        if (!$siswa) {
            return null;
        }

        $kelasIdKey = (int) ($pendaftaran->kelas_id ?? 0);
        $idempotencyKey = 'tagihan_dp:pendaftaran:' . $pendaftaran->id . ':kelas:' . $kelasIdKey;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $level = ($pendaftaran->kelas && $pendaftaran->kelas->level) ? $pendaftaran->kelas->level : $pendaftaran->level;
        $jadwal = ($pendaftaran->kelas && $pendaftaran->kelas->jadwal) ? $pendaftaran->kelas->jadwal : $pendaftaran->jadwal;
        $jenisKelas = $level ? $level->jenis_kelas : '-';
        $namaLevel = $level ? $level->nama_level : '-';
        $jadwalText = $jadwal ? $jadwal->deskripsi : '-';
        $nominalDp = (int) ($pendaftaran->nominal_dp ?? 0);
        $nominalText = $nominalDp > 0 ? ('Rp ' . number_format($nominalDp, 0, ',', '.')) : 'Sesuai tagihan pada portal';
        $batasText = $pendaftaran->batas_waktu_dp_at
            ? $pendaftaran->batas_waktu_dp_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA (2 hari / 48 jam)'
            : '2 hari (48 jam)';
        $linkBayar = route('siswa.pembayaran');

        $pesan = "Halo {$siswa->nama},\n\n"
            . "Terima kasih telah menyetujui penawaran jadwal kelas IEC.\n\n"
            . "Detail Kelas:\n"
            . "• Jenis Kelas: {$jenisKelas}\n"
            . "• Level: {$namaLevel}\n"
            . "• Jadwal: {$jadwalText}\n"
            . "• Nominal DP: {$nominalText}\n"
            . "• Batas Pembayaran DP: {$batasText}\n\n"
            . "Silakan login ke website IEC pada menu Pembayaran untuk menyelesaikan DP dan mengunggah bukti pembayaran:\n"
            . "{$linkBayar}\n\n"
            . "Catatan: Jika tidak ada konfirmasi/pembayaran DP dalam 2 hari (48 jam), Anda dianggap tidak mengikuti kelas tersebut.\n\n"
            . 'Terima kasih.';

        return $this->dispatchLoggedNotification(
            $siswa,
            $pendaftaran,
            $idempotencyKey,
            WhatsappNotification::TYPE_KONFIRMASI,
            $pesan
        );
    }

    public function buildOptionBNoticeMessage(Pendaftaran $pendaftaran): string
    {
        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $namaSiswa = $pendaftaran->siswa ? $pendaftaran->siswa->nama : 'Calon Siswa';
        $jadwalText = $pendaftaran->jadwal ? $pendaftaran->jadwal->deskripsi : 'jadwal pilihan Anda';
        $linkPenawaran = route('siswa.penawaran-jadwal');

        return "Halo, {$namaSiswa}!\n\n"
            . "Terima kasih telah mendaftar di Synvora IEC.\n\n"
            . "Jadwal pilihan Anda ({$jadwalText}) saat ini belum tersedia. Anda dapat memilih untuk menunggu hingga kelompok kelas dengan jadwal pilihan Anda dibuka (belum perlu membayar DP sebelum kelas dibuka).\n\n"
            . "Silakan login ke website Synvora IEC untuk melakukan konfirmasi:\n"
            . "{$linkPenawaran}\n\n"
            . "Website: https://synvoraiec.web.id/\n\n"
            . "Terima kasih.\n"
            . 'Synvora IEC.';
    }

    public function buildOptionCNoticeMessage(Pendaftaran $pendaftaran): string
    {
        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $namaSiswa = $pendaftaran->siswa ? $pendaftaran->siswa->nama : 'Calon Siswa';
        $jadwalText = $pendaftaran->jadwal ? $pendaftaran->jadwal->deskripsi : 'jadwal pilihan awal';
        $linkPenawaran = route('siswa.penawaran-jadwal');

        return "Halo, {$namaSiswa}!\n\n"
            . "Terkait pendaftaran Anda di Synvora IEC, jadwal pilihan awal ({$jadwalText}) saat ini belum tersedia.\n\n"
            . "Jika tidak ingin menunggu pembukaan kelas, Anda dapat membatalkan pendaftaran melalui website IEC (riwayat pendaftaran tetap tersimpan).\n\n"
            . "Silakan login untuk melakukan konfirmasi:\n"
            . "{$linkPenawaran}\n\n"
            . "Website: https://synvoraiec.web.id/\n\n"
            . "Terima kasih.\n"
            . 'Synvora IEC.';
    }

    public function buildUnavailableScheduleNoticeMessage(Pendaftaran $pendaftaran): string
    {
        return $this->buildOptionBNoticeMessage($pendaftaran);
    }

    /**
     * Satu sumber penyusun pratinjau pesan WhatsApp untuk Modal Penawaran Owner
     * agar teks pratinjau 100% identik dengan pesan yang dikirim melalui Fonnte.
     *
     * @return array{nama_penerima: string, nomor_wa: string, jenis_penawaran: string, jadwal_ditawarkan: string, isi_pesan: string}
     */
    public function buildOfferPreviewPayload(Pendaftaran $pendaftaran, string $mode, ?\App\Models\Kelas $kelas = null): array
    {
        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal', 'tesPenempatan']);
        $siswa = $pendaftaran->siswa;
        $namaSiswa = $siswa ? $siswa->nama : '-';
        $nomorWa = $siswa ? ($siswa->no_whatsapp ?: '-') : '-';
        $jenjang = $pendaftaran->jenjang_pendidikan ?: ($siswa?->jenjang_pendidikan ?? null);

        if ($mode === 'opsi_c') {
            return [
                'nama_penerima' => $namaSiswa,
                'nomor_wa' => $nomorWa,
                'jenis_penawaran' => 'Opsi C — Informasi Pembatalan (Konfirmasi di Website)',
                'jadwal_ditawarkan' => $pendaftaran->jadwal ? ($pendaftaran->jadwal->deskripsi . ' (Belum Tersedia)') : 'Belum Tersedia',
                'isi_pesan' => $this->buildOptionCNoticeMessage($pendaftaran),
            ];
        }

        if (in_array($mode, ['opsi_b', 'kirim_tidak_tersedia'], true) || !$kelas) {
            return [
                'nama_penerima' => $namaSiswa,
                'nomor_wa' => $nomorWa,
                'jenis_penawaran' => 'Opsi B — Menunggu Kelas Dibuka',
                'jadwal_ditawarkan' => $pendaftaran->jadwal ? ($pendaftaran->jadwal->deskripsi . ' (Menunggu Pembukaan)') : 'Menunggu Pembukaan Kelas',
                'isi_pesan' => $this->buildOptionBNoticeMessage($pendaftaran),
            ];
        }

        $kelas->loadMissing(['level', 'jadwal']);
        $level = $kelas->level ?: $pendaftaran->level;
        $jadwal = $kelas->jadwal ?: $pendaftaran->jadwal;
        $jenisKelas = $level ? $level->jenis_kelas : '-';
        $namaLevel = $level ? $level->nama_level : '-';
        $jadwalText = $jadwal
            ? $jadwal->hari . ' (' . substr((string) $jadwal->jam_mulai, 0, 5) . '–' . substr((string) $jadwal->jam_selesai, 0, 5) . ' WITA)'
            : '-';

        $jadwalAwalId = ($pendaftaran->tesPenempatan && $pendaftaran->tesPenempatan->jadwal_awal_id)
            ? (int) $pendaftaran->tesPenempatan->jadwal_awal_id
            : (int) $pendaftaran->jadwal_id;
        $isInitialMatch = ($jadwal && $jadwalAwalId > 0) ? ((int) $jadwal->id === $jadwalAwalId) : null;

        $jenisPenawaran = $isInitialMatch === true
            ? 'Penawaran Jadwal Awal Tersedia (Konfirmasi Kelas)'
            : 'Opsi A — Penawaran Jadwal Alternatif';

        $isiPesan = $this->buildPlacementMessage(
            $namaSiswa,
            $jenisKelas,
            $namaLevel,
            $jadwalText,
            $isInitialMatch,
            route('siswa.penawaran-jadwal'),
            $jenjang
        );

        return [
            'nama_penerima' => $namaSiswa,
            'nomor_wa' => $nomorWa,
            'jenis_penawaran' => $jenisPenawaran,
            'jadwal_ditawarkan' => trim($kelas->displayGroupName() . ' — ' . $jadwalText),
            'isi_pesan' => $isiPesan,
        ];
    }

    /**
     * Membuat teks & URL wa.me otomatis untuk jadwal tes penempatan offline
     * agar Owner dapat mengirim langsung lewat WhatsApp Web/HP tanpa API gateway.
     */
    public function buildPlacementTestScheduleWaUrl(
        Pendaftaran $pendaftaran,
        \App\Models\TesPenempatan $tes
    ): ?string {
        $pendaftaran->loadMissing(['siswa']);
        $siswa = $pendaftaran->siswa;
        if (!$siswa || !$tes->jadwal_tes_at) {
            return null;
        }

        $phone = $this->normalizeIndonesianPhone($siswa->no_whatsapp);
        if (!$phone) {
            return null;
        }

        $jadwalLabel = $tes->formattedJadwalTes() ?? $tes->jadwal_tes_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA';
        $catatan = trim((string) ($tes->catatan_jadwal_tes ?? ''));

        $pesan = "Halo {$siswa->nama},\n"
            . "Anda dijadwalkan untuk mengikuti *Tes Penempatan Offline IEC Parepare*:\n\n"
            . "Hari & Tanggal / Jam : {$jadwalLabel}\n"
            . "Tempat : Bimbingan Belajar International English Course (IEC) Parepare\n"
            . ($catatan !== '' ? "Catatan : {$catatan}\n" : '')
            . "\nMohon hadir tepat waktu sesuai jadwal di atas. Informasi lengkap juga tersedia di portal siswa IEC.";

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($pesan);
    }

    /**
     * Mengirim pemberitahuan WhatsApp jadwal tes penempatan offline (hari, tanggal & jam)
     * kepada siswa dengan riwayat Pernah kursus.
     */
    public function queuePlacementTestScheduleNotification(
        Pendaftaran $pendaftaran,
        \App\Models\TesPenempatan $tes
    ): ?WhatsappNotification {
        $pendaftaran->loadMissing(['siswa']);
        $siswa = $pendaftaran->siswa;
        if (!$siswa || !$tes->jadwal_tes_at) {
            return null;
        }

        $jadwalLabel = $tes->formattedJadwalTes() ?? $tes->jadwal_tes_at->timezone('Asia/Makassar')->format('d M Y, H.i') . ' WITA';
        $catatan = trim((string) ($tes->catatan_jadwal_tes ?? ''));

        $idempotencyKey = 'penempatan:jadwal_tes:' . $pendaftaran->id
            . ':' . $tes->jadwal_tes_at->format('YmdHi')
            . ':' . substr(md5($catatan), 0, 8);

        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $pesan = "Halo {$siswa->nama},\n"
            . "Anda dijadwalkan untuk mengikuti *Tes Penempatan Offline IEC Parepare*:\n\n"
            . "Hari & Tanggal / Jam : {$jadwalLabel}\n"
            . "Tempat : Bimbingan Belajar International English Course (IEC) Parepare\n"
            . ($catatan !== '' ? "Catatan : {$catatan}\n" : '')
            . "\nMohon hadir tepat waktu sesuai jadwal di atas. Informasi lengkap juga dapat dilihat pada portal siswa IEC.";

        return $this->dispatchLoggedNotification(
            $siswa,
            $pendaftaran,
            $idempotencyKey,
            WhatsappNotification::TYPE_PENEMPATAN,
            $pesan
        );
    }

    /**
     * Pemberitahuan WA ketika jadwal pilihan awal siswa belum memiliki kelas aktif
     * (Opsi B: Menunggu Kelas Dibuka atau Opsi C: Informasi Pembatalan via Website).
     */
    public function queueUnavailableScheduleNoticeForStudent(Pendaftaran $pendaftaran, string $optionMode = 'opsi_b'): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'level', 'jadwal']);
        $siswa = $pendaftaran->siswa;
        if (!$siswa) {
            return null;
        }

        $normalizedMode = $optionMode === 'opsi_c' ? 'opsi_c' : 'opsi_b';
        $pesan = $normalizedMode === 'opsi_c'
            ? $this->buildOptionCNoticeMessage($pendaftaran)
            : $this->buildOptionBNoticeMessage($pendaftaran);

        $idempotencyKey = 'penawaran_' . $normalizedMode . ':pendaftaran:' . $pendaftaran->id;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            if (in_array($existing->status_pengiriman, [
                WhatsappNotification::STATUS_GAGAL,
                WhatsappNotification::STATUS_DILEWATI,
                WhatsappNotification::STATUS_ANTREAN,
            ], true)) {
                $normalizedPhone = $this->normalizeIndonesianPhone($siswa->no_whatsapp);
                if (!$siswa->hasActiveWhatsappConsent()) {
                    $existing->update([
                        'isi_pesan' => $pesan,
                        'status_pengiriman' => WhatsappNotification::STATUS_DILEWATI,
                        'keterangan_kesalahan' => 'Dilewati karena siswa belum memberikan persetujuan notifikasi WhatsApp.',
                    ]);
                    return $existing->fresh();
                }

                $existing->update([
                    'nomor_tujuan' => $normalizedPhone ?: $existing->nomor_tujuan,
                    'isi_pesan' => $pesan,
                    'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
                    'keterangan_kesalahan' => null,
                ]);
                return $this->sendNotification($existing->fresh());
            }
            return $existing;
        }

        return $this->dispatchLoggedNotification(
            $siswa,
            $pendaftaran,
            $idempotencyKey,
            WhatsappNotification::TYPE_PENEMPATAN,
            $pesan
        );
    }

    /**
     * Mengirim pemberitahuan WhatsApp (Fonnte) ke nomor WA Owner ketika siswa memberikan
     * feedback/respons atas penawaran jadwal, pilihan Opsi A/B/C, konfirmasi kelas, atau chat.
     * Sumber nomor WA Owner: kolom users.no_whatsapp role Owner, dengan fallback config('iec_payment.office.whatsapp').
     *
     * @return array{sent: int, failed: int, targets: array<int, string>, errors: array<int, string>}
     */
    public function notifyOwnersStudentFeedback(
        \App\Models\Siswa $siswa,
        string $kategoriFeedback,
        string $detailFeedback,
        ?Pendaftaran $pendaftaran = null
    ): array {
        $targets = [];

        try {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'no_whatsapp')) {
                $owners = User::role('Owner')->get();
                foreach ($owners as $owner) {
                    $normalized = $this->normalizeIndonesianPhone($owner->no_whatsapp);
                    if ($normalized) {
                        $targets[$normalized] = $normalized;
                    }
                }
            }
        } catch (Throwable $e) {
            // Fallback ke nomor resmi IEC bila role belum tersedia
        }

        if (empty($targets)) {
            $officeWa = $this->normalizeIndonesianPhone((string) config('iec_payment.office.whatsapp', ''));
            if ($officeWa) {
                $targets[$officeWa] = $officeWa;
            }
        }

        $targetList = array_values($targets);
        if (empty($targetList)) {
            return [
                'sent' => 0,
                'failed' => 0,
                'targets' => [],
                'errors' => ['Nomor WhatsApp Owner belum diisi atau tidak valid.'],
            ];
        }

        $fonnteToken = (string) config('whatsapp.fonnte_token', '');
        if ($fonnteToken === '') {
            return [
                'sent' => 0,
                'failed' => count($targetList),
                'targets' => $targetList,
                'errors' => ['Integrasi Fonnte belum dikonfigurasi (FONNTE_TOKEN kosong).'],
            ];
        }

        $kelasInfo = '-';
        $jadwalInfo = '-';
        $jenjangInfo = (string) ($siswa->jenjang_pendidikan ?: '-');
        if ($pendaftaran) {
            $pendaftaran->loadMissing(['level', 'kelas.level', 'kelas.jadwal', 'jadwal']);
            if (!empty($pendaftaran->jenjang_pendidikan)) {
                $jenjangInfo = (string) $pendaftaran->jenjang_pendidikan;
            }
            $lvl = ($pendaftaran->kelas && $pendaftaran->kelas->level)
                ? $pendaftaran->kelas->level
                : $pendaftaran->level;
            $jdw = ($pendaftaran->kelas && $pendaftaran->kelas->jadwal)
                ? $pendaftaran->kelas->jadwal
                : $pendaftaran->jadwal;
            if ($lvl) {
                $kelasInfo = trim($lvl->jenis_kelas . ' ' . $lvl->nama_level);
            }
            if ($jdw) {
                $jadwalInfo = (string) ($jdw->deskripsi ?: ($jdw->hari . ' ' . substr((string) $jdw->jam_mulai, 0, 5)));
            }
        }

        $linkOwner = route('owner.dashboard');
        $noWaSiswa = (string) ($siswa->no_whatsapp ?: '-');
        $pesanOwner = "[IEC - Feedback Siswa] {$kategoriFeedback}\n\n"
            . "Nama Siswa: {$siswa->nama}\n"
            . "No. WA Siswa: {$noWaSiswa}\n"
            . "Jenjang: {$jenjangInfo}\n"
            . "Program/Level: {$kelasInfo}\n"
            . "Jadwal: {$jadwalInfo}\n\n"
            . "Detail Feedback:\n"
            . trim($detailFeedback) . "\n\n"
            . "Tindak lanjuti melalui Dashboard Owner:\n"
            . "{$linkOwner}";

        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($targetList as $phone) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => $fonnteToken,
                ])
                    ->asForm()
                    ->timeout((int) config('whatsapp.timeout', 15))
                    ->post('https://api.fonnte.com/send', [
                        'target' => $phone,
                        'message' => $pesanOwner,
                    ]);

                $responseData = $response->json() ?? [];
                $isSent = $response->successful() && (data_get($responseData, 'status') !== false);

                if ($isSent) {
                    $sent++;
                } else {
                    $failed++;
                    $err = data_get($responseData, 'reason')
                        ?: data_get($responseData, 'message')
                        ?: ('Fonnte API HTTP ' . $response->status());
                    $errors[] = mb_substr((string) $err, 0, 300);
                    Log::warning('Fonnte WhatsApp Owner feedback notification failed', [
                        'siswa_id' => $siswa->id,
                        'kategori' => $kategoriFeedback,
                        'http_status' => $response->status(),
                    ]);
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[] = mb_substr('Gagal terhubung ke Fonnte API: ' . $e->getMessage(), 0, 300);
                Log::error('Fonnte WhatsApp Owner feedback exception', [
                    'siswa_id' => $siswa->id,
                    'kategori' => $kategoriFeedback,
                ]);
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'targets' => $targetList,
            'errors' => $errors,
        ];
    }

    private function dispatchLoggedNotification(
        \App\Models\Siswa $siswa,
        Pendaftaran $pendaftaran,
        string $idempotencyKey,
        string $jenisNotifikasi,
        string $pesan,
        ?string $templateName = null
    ): WhatsappNotification {
        $nomorTujuan = $this->normalizeIndonesianPhone($siswa->no_whatsapp);

        if (!$siswa->hasActiveWhatsappConsent()) {
            $alasan = $siswa->whatsapp_consent_revoked_at
                ? 'Dilewati karena siswa telah mencabut persetujuan notifikasi WhatsApp.'
                : 'Dilewati karena siswa belum memberikan persetujuan notifikasi WhatsApp.';

            return WhatsappNotification::create([
                'siswa_id' => $siswa->id,
                'pendaftaran_id' => $pendaftaran->id,
                'idempotency_key' => $idempotencyKey,
                'nomor_tujuan' => $nomorTujuan ?: (string) ($siswa->no_whatsapp ?? '-'),
                'jenis_notifikasi' => $jenisNotifikasi,
                'template_name' => $templateName,
                'isi_pesan' => $pesan,
                'status_pengiriman' => WhatsappNotification::STATUS_DILEWATI,
                'keterangan_kesalahan' => $alasan,
            ]);
        }

        if (!$nomorTujuan) {
            return WhatsappNotification::create([
                'siswa_id' => $siswa->id,
                'pendaftaran_id' => $pendaftaran->id,
                'idempotency_key' => $idempotencyKey,
                'nomor_tujuan' => (string) ($siswa->no_whatsapp ?? '-'),
                'jenis_notifikasi' => $jenisNotifikasi,
                'template_name' => $templateName,
                'isi_pesan' => $pesan,
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => 'Format nomor WhatsApp tidak valid.',
            ]);
        }

        $record = WhatsappNotification::create([
            'siswa_id' => $siswa->id,
            'pendaftaran_id' => $pendaftaran->id,
            'idempotency_key' => $idempotencyKey,
            'nomor_tujuan' => $nomorTujuan,
            'jenis_notifikasi' => $jenisNotifikasi,
            'template_name' => $templateName,
            'isi_pesan' => $pesan,
            'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
        ]);

        if ($this->isConfigured()) {
            try {
                SendWhatsAppNotificationJob::dispatch($record->id);
            } catch (Throwable $e) {
                $record->update([
                    'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                    'keterangan_kesalahan' => mb_substr('Gagal menjadwalkan pengiriman WhatsApp: ' . $e->getMessage(), 0, 500),
                ]);
            }
        } else {
            $record->update([
                'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                'keterangan_kesalahan' => 'Konfigurasi gateway WhatsApp belum diatur. Pengiriman tidak diklaim berhasil.',
            ]);
        }

        return $record->fresh();
    }

    private function buildMetaPayload(WhatsappNotification $record, string $normalizedPhone): array
    {
        if (!empty($record->template_name)) {
            return [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $normalizedPhone,
                'type' => 'template',
                'template' => [
                    'name' => $record->template_name,
                    'language' => [
                        'code' => config('whatsapp.templates.language', 'id'),
                    ],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $normalizedPhone,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $record->isi_pesan,
            ],
        ];
    }
}