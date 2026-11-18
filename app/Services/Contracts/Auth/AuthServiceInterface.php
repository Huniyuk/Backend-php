<?php

namespace App\Services\Contracts\Auth;

use App\Models\User;

interface AuthServiceInterface
{
    public function register(array $data): array;

    public function login(array $credentials): array;

    public function logout(User $user): bool;

    public function changePassword(User $user, array $data): void;

    public function forgotPassword(string $email): array;

    public function verifyResetOtp(string $email, string $otp): array;

    public function resetPassword(array $data): array;
}
