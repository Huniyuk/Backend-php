<?php

namespace App\Listeners;

use App\Events\TagihanPembayaranSettled;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;

class SendWhatsAppPembayaranSettled
{
    public function __construct(
        private readonly WhatsAppNotificationServiceInterface $whatsappService
    ) {}

    public function handle(TagihanPembayaranSettled $event): void
    {
        try {
            $this->whatsappService->sendPembayaranLunasNotification($event->tagihan);
        } catch (\Throwable) {
        }
    }
}
