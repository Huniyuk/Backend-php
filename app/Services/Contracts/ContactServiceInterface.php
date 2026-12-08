<?php

namespace App\Services\Contracts;

interface ContactServiceInterface
{
    /**
     * Kirim pesan kontak dari halaman web ke email resmi HuniYuk.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function sendContactMessage(array $data): array;
}
