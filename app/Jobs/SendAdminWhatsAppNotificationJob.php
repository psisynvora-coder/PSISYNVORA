<?php

namespace App\Jobs;

use App\Models\NotifikasiAdmin;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendAdminWhatsAppNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $notifikasiAdminId) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $record = NotifikasiAdmin::find($this->notifikasiAdminId);
        if (!$record) {
            return;
        }

        $whatsAppService->deliverAdminNotification($record);
    }
}
