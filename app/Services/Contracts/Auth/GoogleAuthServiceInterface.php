<?php

namespace App\Services\Contracts\Auth;

interface GoogleAuthServiceInterface
{
    public function isConfigured(): bool;

    public function redirectUrl(?string $mobileRedirectUri = null): string;

    public function resolveFrontendCallbackUrl(?string $state = null): string;

    /**
     * Proses callback Google dan kembalikan kode login sekali pakai untuk frontend.
     */
    public function handleCallback(string $code, string $state): string;

    /**
     * Tukar kode login sekali pakai dengan token Sanctum.
     *
     * @return array{user: \App\Models\User, role: ?string, token: string}
     */
    public function exchangeCode(string $code): array;

    public function frontendCallbackUrl(): string;
}
