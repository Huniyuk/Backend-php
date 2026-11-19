<?php

namespace App\Services\Implementasi\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Contracts\Auth\AuthRepositoryInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

        Cache::forget('otp_verified_user_' . $user->id);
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

    public function sendSecurityOtp(User $user): array
    {
        $cooldownKey = 'otp_cooldown_user_' . $user->id;

        if (Cache::has($cooldownKey)) {
            $secondsRemaining = (int) ceil(Cache::get($cooldownKey) - now()->timestamp);
            $secondsRemaining = max(1, $secondsRemaining);

            return [
                'status'  => 429,
                'message' => "Silakan tunggu {$secondsRemaining} detik sebelum meminta kode OTP kembali.",
            ];
        }

        $user->sendProfileSecurityOtpNotification();

        Cache::put($cooldownKey, now()->addMinutes(2)->timestamp, now()->addMinutes(2));

        return [
            'status'  => 200,
            'message' => 'Kode OTP keamanan telah dikirim ke email Anda.',
        ];
    }

    public function verifySecurityOtp(User $user, string $otp): array
    {
        if (empty($user->security_otp) || ! hash_equals((string) $user->security_otp, (string) $otp)) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP salah atau tidak valid.'],
            ]);
        }

        if ($user->security_otp_expires_at && $user->security_otp_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP telah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }

        $user->update([
            'security_otp'            => null,
            'security_otp_expires_at' => null,
        ]);

        Cache::forget('otp_cooldown_user_' . $user->id);
        Cache::put('otp_verified_user_' . $user->id, true, now()->addMinutes(15));

        return [
            'status'             => 200,
            'message'            => 'Kode OTP valid. Izin ubah password diberikan.',
            'expires_in_minutes' => 15,
        ];
    }

    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        if ($avatar) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $avatar->store('avatars', 'public');
        }

        if ($user->hasRole(RoleName::OWNER_KOS) && array_key_exists('nama_kos', $data)) {
            if ($user->kost) {
                $user->kost->update(['nama_kost' => $data['nama_kos']]);
            } else {
                $user->kost()->create([
                    'nama_kost' => $data['nama_kos'],
                ]);
            }
        }
        unset($data['nama_kos']);

        $updateFields = [];
        foreach (['name', 'email', 'phone_number', 'avatar'] as $field) {
            if (array_key_exists($field, $data)) {
                $updateFields[$field] = $data[$field];
            }
        }

        if (! empty($updateFields)) {
            $user->update($updateFields);
        }

        return $user->fresh();
    }
}
