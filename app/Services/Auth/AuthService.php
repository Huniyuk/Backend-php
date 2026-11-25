<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        protected AuthRepositoryInterface $authRepository,
        protected FileStorageServiceInterface $fileStorage
    ) {}

    public function register(array $data): array
    {
        unset($data['password_confirmation']);

        return DB::transaction(function () use ($data) {
            /** @var User $user */
            $user = $this->authRepository->create($data);
            $user->assignRole(RoleName::PENGHUNI_KOS);

            $token = $user->createToken('auth_token')->plainTextToken;

            return [
                'user'  => $user,
                'role'  => $user->getRoleNames()->first(),
                'token' => $token,
            ];
        });
    }

    public function login(array $credentials): array
    {
        $user = $this->authRepository->findByEmail($credentials['email']);

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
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
        return (bool) $user->currentAccessToken()?->delete();
    }

    public function changePassword(User $user, array $data): void
    {
        $this->authRepository->update($user, [
            'password' => $data['password'],
        ]);

        $this->authRepository->revokeAllTokens($user);
        Cache::forget('otp_verified_user_' . $user->id);
    }

    public function forgotPassword(string $email): array
    {
        $user = $this->findUserByEmailOrFail($email);
        $user->sendPasswordResetOtpNotification();

        return [
            'status'  => 200,
            'message' => 'Kode OTP untuk reset password telah dikirim ke email Anda.',
        ];
    }

    public function verifyResetOtp(string $email, string $otp): array
    {
        $user = $this->findUserByEmailOrFail($email);
        $this->assertValidOtp($user->password_reset_otp, $otp, $user->password_reset_otp_expires_at);

        return [
            'status'  => 200,
            'message' => 'Kode OTP valid.',
        ];
    }

    public function resetPassword(array $data): array
    {
        $user = $this->findUserByEmailOrFail($data['email']);
        $this->assertValidOtp($user->password_reset_otp, $data['otp'], $user->password_reset_otp_expires_at);

        $this->authRepository->update($user, [
            'password'                      => $data['password'],
            'password_reset_otp'            => null,
            'password_reset_otp_expires_at' => null,
        ]);

        $this->authRepository->revokeAllTokens($user);

        return [
            'status'  => 200,
            'message' => 'Password berhasil direset. Silakan login dengan password baru Anda.',
        ];
    }

    public function sendSecurityOtp(User $user): array
    {
        $cooldownKey = 'otp_cooldown_user_' . $user->id;

        if (Cache::has($cooldownKey)) {
            $secondsRemaining = max(1, (int) ceil(Cache::get($cooldownKey) - now()->timestamp));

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
        $this->assertValidOtp($user->security_otp, $otp, $user->security_otp_expires_at);

        $this->authRepository->update($user, [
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
            $this->fileStorage->delete($user->avatar);
            $data['avatar'] = $this->fileStorage->store($avatar, 'avatars');
        }

        if ($user->hasRole(RoleName::OWNER_KOS) && array_key_exists('nama_kos', $data) && !empty($data['nama_kos'])) {
            $this->authRepository->upsertOwnerKost($user, $data['nama_kos']);
        }
        unset($data['nama_kos']);

        $updateFields = array_intersect_key($data, array_flip(['name', 'email', 'phone_number', 'avatar']));
        if (!empty($updateFields)) {
            $this->authRepository->update($user, $updateFields);
        }

        return $user->fresh(['roles', 'kost']);
    }

    private function findUserByEmailOrFail(string $email): User
    {
        $user = $this->authRepository->findByEmail($email);

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['Alamat email tidak terdaftar.'],
            ]);
        }

        return $user;
    }

    private function assertValidOtp(?string $storedOtp, string $submittedOtp, mixed $expiresAt): void
    {
        if (empty($storedOtp) || !hash_equals((string) $storedOtp, (string) $submittedOtp)) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP salah atau tidak valid.'],
            ]);
        }

        if ($expiresAt && $expiresAt->isPast()) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP telah kedaluwarsa. Silakan minta kode baru.'],
            ]);
        }
    }
}
