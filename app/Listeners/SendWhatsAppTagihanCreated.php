<?php

namespace App\Listeners;

use App\Events\TagihanSewaCreated;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;

class SendWhatsAppTagihanCreated
{
    public function __construct(
        private readonly WhatsAppNotificationServiceInterface $whatsappService
    ) {}

    public function handle(TagihanSewaCreated $event): void
    {
        try {
            $this->whatsappService->sendTagihanBaruNotification($event->tagihan);
        } catch (\Throwable) {
        }
    }
}
