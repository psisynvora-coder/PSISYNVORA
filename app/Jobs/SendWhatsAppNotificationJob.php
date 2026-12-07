<?php

namespace App\Jobs;

use App\Models\WhatsappNotification;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWhatsAppNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    public function __construct(public int $whatsappNotificationId)
    {
    }

    public function handle(WhatsAppService $whatsAppService): void
    {
        $record = WhatsappNotification::with('siswa')->find($this->whatsappNotificationId);
        if (!$record) {
            return;
        }

        $whatsAppService->sendNotification($record);
    }
}
