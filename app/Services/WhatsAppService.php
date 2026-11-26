<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\Pendaftaran;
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
        return !empty(env('FONNTE_TOKEN'));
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

    public function buildPlacementMessage(string $namaSiswa, string $jenisKelas, string $level, string $jadwal): string
    {
        return "Halo {$namaSiswa},\n\n"
            . "Owner IEC telah menawarkan penempatan kelas untuk Anda.\n\n"
            . "Jenis Kelas: {$jenisKelas}\n"
            . "Level: {$level}\n"
            . "Jadwal: {$jadwal}\n\n"
            . "Balas langsung pesan ini:\n"
            . "• Ketik *TERIMA* untuk menyetujui penawaran jadwal\n"
            . "• Ketik *TOLAK [alasan]* jika jadwal tidak sesuai (contoh: TOLAK Bentrok jam kuliah)\n\n"
            . "Atau Anda juga dapat merespons melalui akun IEC.\n\n"
            . "Terima kasih.";
    }

    public function buildConfirmationMessage(string $namaSiswa): string
    {
        return "Halo {$namaSiswa},\n\n"
            . "IEC meminta konfirmasi keikutsertaan Anda pada kelas yang telah ditentukan.\n\n"
            . "Silakan login ke akun IEC untuk memberikan konfirmasi keikutsertaan.\n\n"
            . "Terima kasih.";
    }

    /**
     * Notification 1: Penempatan Kelas (ONLY after Owner saves placement/offer decision).
     * Protected by active student consent + idempotency key.
     */
    public function queuePlacementNotification(Pendaftaran $pendaftaran, ?int $penawaranJadwalId = null): ?WhatsappNotification
    {
        if (!Schema::hasTable('whatsapp_notifications')) {
            return null;
        }

        $pendaftaran->loadMissing(['siswa', 'kelas.level', 'kelas.jadwal', 'level', 'jadwal']);
        $siswa = $pendaftaran->siswa;

        if (!$siswa) {
            return null;
        }

        if (!$pendaftaran->penempatan_oleh_owner || !$pendaftaran->kelas_id || !$pendaftaran->level_id) {
            return null;
        }

        $idempotencyKey = $penawaranJadwalId !== null
            ? 'penempatan:penawaran:' . $penawaranJadwalId
            : 'penempatan:pendaftaran:' . $pendaftaran->id;
        $existing = WhatsappNotification::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            // Do not auto-resend on subsequent Owner edits (prevents duplicate spam)
            return $existing;
        }

        $level = ($pendaftaran->kelas && $pendaftaran->kelas->level)
            ? $pendaftaran->kelas->level
            : $pendaftaran->level;
        $jadwal = ($pendaftaran->kelas && $pendaftaran->kelas->jadwal)
            ? $pendaftaran->kelas->jadwal
            : $pendaftaran->jadwal;

        $jenisKelas = $level ? $level->jenis_kelas : '-';
        $namaLevel = $level ? $level->nama_level : '-';
        $jadwalText = $jadwal
            ? $jadwal->hari . ' (' . substr((string) $jadwal->jam_mulai, 0, 5) . '–' . substr((string) $jadwal->jam_selesai, 0, 5) . ' WITA)'
            : '-';

        $pesan = $this->buildPlacementMessage($siswa->nama, $jenisKelas, $namaLevel, $jadwalText);
        $templateName = config('whatsapp.templates.penempatan_kelas') ?: null;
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
                'jenis_notifikasi' => WhatsappNotification::TYPE_PENEMPATAN,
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
            'jenis_notifikasi' => WhatsappNotification::TYPE_PENEMPATAN,
            'template_name' => $templateName,
            'isi_pesan' => $pesan,
            'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
        ]);

        SendWhatsAppNotificationJob::dispatch($record->id);

        return $record->fresh();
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

        $normalizedPhone = $this->normalizeIndonesianPhone($record->nomor_tujuan);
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

        $fonnteToken = (string) env('FONNTE_TOKEN', '');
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

        $record->update([
            'status_pengiriman' => WhatsappNotification::STATUS_ANTREAN,
            'keterangan_kesalahan' => null,
        ]);

        SendWhatsAppNotificationJob::dispatch($record->id);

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