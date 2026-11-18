<?php

namespace App\Services\Implementasi\Auth;

use App\Models\User;
use App\Repositories\Contracts\Auth\AuthRepositoryInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        protected AuthRepositoryInterface $authRepository
    ) {}

    public function register(array $data): array
    {
        unset($data['password_confirmation']);

        $user = $this->authRepository->createUser($data);

        $user->assignRole(\App\Enums\RoleName::PENGHUNI_KOS);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => $user,
            'role'  => $user->getRoleNames()->first(),
            'token' => $token,
        ];
    }

    public function login(array $credentials): array
    {
        $user = $this->authRepository->findByEmail($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => $user,
            'role'  => $user->getRoleNames()->first(),
            'token' => $token,
        ];
    }

    public function logout(User $user): bool
    {
        return (bool) $user->currentAccessToken()->delete();
    }

    public function changePassword(User $user, array $data): void
    {
        $user->update([
            'password' => $data['password'],
        ]);

        $user->tokens()->delete();
    }

    public function forgotPassword(string $email): array
    {
        $user = $this->authRepository->findByEmail($email);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email tidak terdaftar.'],
            ]);
        }

        $user->sendPasswordResetOtpNotification();

        return [
            'status'  => 200,
            'message' => 'Kode OTP untuk reset password telah dikirim ke email Anda.',
        ];
    }

    public function verifyResetOtp(string $email, string $otp): array
    {
        $user = $this->authRepository->findByEmail($email);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email tidak terdaftar.'],
            ]);
        }

        if (empty($user->password_reset_otp) || ! hash_equals((string) $user->password_reset_otp, (string) $otp)) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP salah atau tidak valid.'],
            ]);
        }

        if ($user->password_reset_otp_expires_at && $user->password_reset_otp_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP telah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }

        return [
            'status'  => 200,
            'message' => 'Kode OTP valid.',
        ];
    }

    public function resetPassword(array $data): array
    {
        $user = $this->authRepository->findByEmail($data['email']);

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email tidak terdaftar.'],
            ]);
        }

        if (empty($user->password_reset_otp) || ! hash_equals((string) $user->password_reset_otp, (string) $data['otp'])) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP salah atau tidak valid.'],
            ]);
        }

        if ($user->password_reset_otp_expires_at && $user->password_reset_otp_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP telah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }

        $user->update([
            'password'                      => $data['password'],
            'password_reset_otp'            => null,
            'password_reset_otp_expires_at' => null,
        ]);

        $user->tokens()->delete();

        return [
            'status'  => 200,
            'message' => 'Password berhasil direset. Silakan login dengan password baru Anda.',
        ];
    }
}
