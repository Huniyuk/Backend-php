<?php

namespace App\Services\Contracts\Auth;

use App\Models\User;
use Illuminate\Http\UploadedFile;

interface AuthServiceInterface
{
    public function register(array $data): array;

    public function registerOwner(array $data): array;

    public function login(array $credentials): array;

    public function logout(User $user): bool;

    public function changePassword(User $user, array $data): void;

    public function forgotPassword(string $email): array;

    public function verifyResetOtp(string $email, string $otp): array;

    public function resetPassword(array $data): array;

    public function sendSecurityOtp(User $user): array;

    public function verifySecurityOtp(User $user, string $otp): array;

    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User;
}
