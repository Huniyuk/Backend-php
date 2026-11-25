<?php

namespace App\Services\Contracts;

interface PembayaranWebhookServiceInterface
{
    public function handle(array $payload): array;
}
