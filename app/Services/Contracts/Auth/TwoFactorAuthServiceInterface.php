<?php

namespace App\Services\Contracts\Auth;

use App\Models\User;

interface TwoFactorAuthServiceInterface
{
    public function setup(User $user): array;

    public function confirm(User $user, string $code): array;

    public function createLoginChallenge(User $user): array;

    public function verifyLoginChallenge(string $twoFactorToken, ?string $code = null, ?string $recoveryCode = null): array;

    public function disable(User $user, string $password, ?string $code = null, ?string $recoveryCode = null): void;

    public function regenerateRecoveryCodes(User $user, string $password): array;
}
