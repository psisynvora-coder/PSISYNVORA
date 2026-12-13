<?php

namespace App\Http\Controllers;

use App\Models\PenawaranJadwal;
use App\Models\Siswa;
use App\Models\WhatsappNotification;
use App\Services\WaitingListService;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class WhatsAppWebhookController extends Controller
{
    /**
     * Meta Webhook Verification (GET).
     */
    public function verify(Request $request)
    {
        $verifyToken = (string) config('whatsapp.verify_token');
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode', ''));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge', ''));

        if ($verifyToken !== '' && $mode === 'subscribe' && hash_equals($verifyToken, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * Handles incoming Fonnte webhook messages AND Meta status callbacks.
     */
    public function handle(Request $request, WhatsAppService $whatsAppService, WaitingListService $waitingListService)
    {
        // 1. Deteksi payload Fonnte (memiliki field 'sender' dan 'message')
        if ($request->has('sender') && $request->has('message')) {
            return $this->handleFonnteIncoming($request, $whatsAppService, $waitingListService);
        }

        // 2. Fallback Meta Webhook Status Callback (POST)
        $appSecret = (string) config('whatsapp.app_secret');
        if ($appSecret === '') {
            return response()->json(['message' => 'Webhook secret not configured.'], 403);
        }

        $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
        $expectedSignature = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

        if ($signatureHeader === '' || !hash_equals($expectedSignature, $signatureHeader)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 403);
        }

        $entries = $request->input('entry', []);
        foreach ($entries as $entry) {
            foreach (data_get($entry, 'changes', []) as $change) {
                foreach (data_get($change, 'value.statuses', []) as $statusItem) {
                    $metaId = data_get($statusItem, 'id');
                    $status = mb_strtolower((string) data_get($statusItem, 'status', ''));
                    $ts = data_get($statusItem, 'timestamp');
                    $eventTime = is_numeric($ts) ? Carbon::createFromTimestamp((int) $ts) : now();

                    if (!$metaId) {
                        continue;
                    }

                    $record = WhatsappNotification::where('meta_message_id', $metaId)->first();
                    if (!$record) {
                        continue;
                    }

                    if ($status === 'sent') {
                        $record->update([
                            'status_pengiriman' => WhatsappNotification::STATUS_TERKIRIM,
                            'sent_at' => $record->sent_at ?? $eventTime,
                        ]);
                    } elseif ($status === 'delivered') {
                        $record->update([
                            'status_pengiriman' => WhatsappNotification::STATUS_DITERIMA,
                            'delivered_at' => $eventTime,
                        ]);
                    } elseif ($status === 'read') {
                        $record->update([
                            'status_pengiriman' => WhatsappNotification::STATUS_DIBACA,
                            'read_at' => $eventTime,
                        ]);
                    } elseif ($status === 'failed') {
                        $errMsg = data_get($statusItem, 'errors.0.title')
                            ?: data_get($statusItem, 'errors.0.message')
                            ?: 'Pengiriman gagal dilaporkan oleh Meta.';
                        $record->update([
                            'status_pengiriman' => WhatsappNotification::STATUS_GAGAL,
                            'keterangan_kesalahan' => mb_substr((string) $errMsg, 0, 500),
                        ]);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok'], 200);
    }

    private function handleFonnteIncoming(
        Request $request,
        WhatsAppService $whatsAppService,
        WaitingListService $waitingListService
    ) {
        $rawSender = (string) $request->input('sender', '');
        $rawMessage = trim((string) $request->input('message', ''));

        $normalizedPhone = $whatsAppService->normalizeIndonesianPhone($rawSender);
        if (!$normalizedPhone || $rawMessage === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'invalid_sender_or_message'], 200);
        }

        $localZeroPhone = '0' . substr($normalizedPhone, 2);
        $siswa = Siswa::where('no_whatsapp', $normalizedPhone)
            ->orWhere('no_whatsapp', $localZeroPhone)
            ->orWhere('no_whatsapp', '+' . $normalizedPhone)
            ->first();

        if (!$siswa) {
            return response()->json(['status' => 'ignored', 'reason' => 'siswa_not_found'], 200);
        }

        $pendaftaran = $siswa->pendaftarans()->latest('id')->first();
        if (!$pendaftaran) {
            return response()->json(['status' => 'ignored', 'reason' => 'pendaftaran_not_found'], 200);
        }

        $activeOffer = PenawaranJadwal::where('pendaftaran_id', $pendaftaran->id)
            ->where('status_penawaran', PenawaranJadwal::STATUS_MENUNGGU_RESPONS)
            ->latest('id')
            ->first();

        if (!$activeOffer) {
            $this->sendAutoReply(
                $normalizedPhone,
                "Halo {$siswa->nama}, saat ini tidak ada penawaran jadwal yang menunggu respons Anda di sistem IEC."
            );
            return response()->json(['status' => 'ignored', 'reason' => 'no_active_offer'], 200);
        }

        // WhatsApp hanya bersifat pemberitahuan.
        // Balasan chat (termasuk TERIMA / TOLAK) tidak boleh otomatis mengubah status pendaftaran atau penawaran.
        $linkPenawaran = route('siswa.penawaran-jadwal');
        $this->sendAutoReply(
            $normalizedPhone,
            "Halo {$siswa->nama}, terima kasih telah menghubungi IEC.\n\n"
            . "Pemberitahuan WhatsApp ini hanya bersifat informasi. Konfirmasi jadwal serta pemilihan Opsi A, B, atau C wajib dilakukan langsung melalui website IEC pada tautan berikut:\n"
            . "{$linkPenawaran}"
        );

        return response()->json([
            'status' => 'notification_only',
            'reason' => 'confirmation_via_website_only',
        ], 200);
    }

    private function sendAutoReply(string $normalizedPhone, string $message): void
    {
        $fonnteToken = (string) config('whatsapp.fonnte_token', '');
        if ($fonnteToken === '') {
            return;
        }

        try {
            Http::withHeaders([
                'Authorization' => $fonnteToken,
            ])
                ->asForm()
                ->timeout(10)
                ->post('https://api.fonnte.com/send', [
                    'target' => $normalizedPhone,
                    'message' => $message,
                ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim balasan otomatis Fonnte', [
                'target' => $normalizedPhone,
            ]);
        }
    }
}