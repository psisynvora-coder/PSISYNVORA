<?php

namespace App\Http\Controllers;

use App\Models\WhatsappNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;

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
     * Meta Webhook Status Callback (POST) with mandatory X-Hub-Signature-256 HMAC verification.
     */
    public function handle(Request $request)
    {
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
}
