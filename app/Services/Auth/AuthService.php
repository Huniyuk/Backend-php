<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Models\Kategori;
use App\Models\User;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use App\Services\Contracts\Auth\AuthServiceInterface;
use App\Services\Contracts\Auth\TwoFactorAuthServiceInterface;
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
        protected FileStorageServiceInterface $fileStorage,
        protected TwoFactorAuthServiceInterface $twoFactorAuth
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

    public function registerOwner(array $data): array
    {
        return DB::transaction(function () use ($data) {
            /** @var User $user */
            $user = $this->authRepository->create([
                'name'            => $data['name'],
                'email'           => $data['email'],
                'phone_number'    => $data['phone_number'],
                'alamat_domisili' => $data['alamat_domisili'] ?? null,
                'password'        => $data['password'],
                'account_status'  => 'pending_approval',
            ]);
            $user->assignRole(RoleName::OWNER_KOS);

            $kategoriId = null;
            if (!empty($data['nama_kategori'])) {
                $kategori = Kategori::query()->firstOrCreate([
                    'nama_kategori' => trim((string) $data['nama_kategori']),
                ]);
                $kategoriId = $kategori->kategori_id;
            }

            $jumlahKamar = (int) $data['jumlah_kamar'];
            $user->kost()->create([
                'nama_kost'         => trim((string) $data['nama_kost']),
                'alamat'            => trim((string) $data['alamat']),
                'jumlah_kamar'      => $jumlahKamar,
                'sisa_kamar'        => $jumlahKamar,
                'status_kamar'      => 'tersedia',
                'harga'             => (int) $data['harga'],
                'deskripsi'         => $data['deskripsi'] ?? null,
                'kategori_id'       => $kategoriId,
                'latitude'          => (float) $data['latitude'],
                'longitude'         => (float) $data['longitude'],
                'status_verifikasi' => 'pending',
            ]);

            $user->load(['roles', 'kost.kategori']);

            return [
                'user'              => $user,
                'role'              => $user->getRoleNames()->first(),
                'requires_approval' => true,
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

        if ($user->isPendingApproval()) {
            throw ValidationException::withMessages([
                'email' => ['Akun pemilik kos Anda masih menunggu persetujuan admin. Anda baru dapat masuk setelah admin mengonfirmasi pendaftaran.'],
            ]);
        }

        if ($user->isRejected()) {
            $reason = trim((string) ($user->rejection_reason ?? ''));
            $msg = $reason !== ''
                ? "Pendaftaran pemilik kos Anda ditolak: {$reason}"
                : 'Pendaftaran pemilik kos Anda ditolak oleh admin.';
            throw ValidationException::withMessages([
                'email' => [$msg],
            ]);
        }

        if ($user->hasTwoFactorEnabled()) {
            return $this->twoFactorAuth->createLoginChallenge($user);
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

        // Cabut token lain, tetapi biarkan sesi perangkat ini tetap masuk.
        $currentToken = $user->currentAccessToken();
        if ($currentToken && method_exists($currentToken, 'getKey')) {
            $user->tokens()->whereKeyNot($currentToken->getKey())->delete();
        } else {
            $this->authRepository->revokeAllTokens($user);
        }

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
        $oldAvatar = $user->avatar;
        $shouldRemoveAvatar = filter_var($data['remove_avatar'] ?? $data['hapus_avatar'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $avatarExplicitlyNull = array_key_exists('avatar', $data) && $data['avatar'] === null;
        unset($data['remove_avatar'], $data['hapus_avatar']);

        if ($avatar) {
            $data['avatar'] = $this->fileStorage->storeAvatar($avatar);
        } elseif (!empty($data['avatar']) && is_string($data['avatar']) && str_starts_with($data['avatar'], 'data:image/')) {
            $data['avatar'] = $this->storeBase64Avatar($data['avatar']);
        } elseif ($shouldRemoveAvatar || $avatarExplicitlyNull) {
            $data['avatar'] = null;
        } else {
            unset($data['avatar']);
        }

        if ($user->hasRole(RoleName::OWNER_KOS) && array_key_exists('nama_kos', $data) && !empty($data['nama_kos'])) {
            $this->authRepository->upsertOwnerKost($user, $data['nama_kos']);
        }
        unset($data['nama_kos']);

        $updateFields = array_intersect_key($data, array_flip(['name', 'email', 'phone_number', 'alamat_domisili', 'avatar']));
        if (!empty($updateFields)) {
            $this->authRepository->update($user, $updateFields);
        }

        if ((array_key_exists('avatar', $updateFields) && $oldAvatar && $oldAvatar !== $updateFields['avatar'])) {
            $this->fileStorage->delete($oldAvatar);
        }

        return $user->fresh(['roles', 'kost']);
    }

    private function storeBase64Avatar(string $dataUri): ?string
    {
        if (!preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUri, $matches)) {
            throw ValidationException::withMessages([
                'avatar' => ['Format foto profil base64 tidak valid.'],
            ]);
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'avatar' => ['Ukuran atau data foto profil tidak valid (maksimal 2MB).'],
            ]);
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $tmpPath = tempnam(sys_get_temp_dir(), 'avatar_');
        if ($tmpPath === false) {
            return null;
        }

        file_put_contents($tmpPath, $binary);

        try {
            $uploaded = new UploadedFile(
                $tmpPath,
                'avatar.' . $ext,
                'image/' . ($ext === 'jpg' ? 'jpeg' : $ext),
                null,
                true
            );

            return $this->fileStorage->storeAvatar($uploaded);
        } finally {
            @unlink($tmpPath);
        }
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
