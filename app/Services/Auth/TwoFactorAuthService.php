<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Contracts\Auth\TwoFactorAuthServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthService implements TwoFactorAuthServiceInterface
{
    private const LOGIN_CHALLENGE_PREFIX = 'two_factor_login:';

    private const CHALLENGE_TTL_SECONDS = 300;

    private const MAX_CHALLENGE_ATTEMPTS = 5;

    private const RECOVERY_CODE_COUNT = 8;

    public function __construct(
        protected Google2FA $google2fa = new Google2FA()
    ) {}

    public function setup(User $user): array
    {
        if ($user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => ['Autentikasi dua faktor (2FA) sudah aktif pada akun Anda.'],
            ]);
        }

        $secret = $this->google2fa->generateSecretKey();

        $user->forceFill([
            'two_factor_secret'         => $secret,
            'two_factor_confirmed_at'   => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestamp' => null,
        ])->save();

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            (string) config('app.name', 'HuniYuk'),
            $user->email,
            $secret
        );

        return [
            'secret'      => $secret,
            'qr_code_url' => $qrCodeUrl,
        ];
    }

    public function confirm(User $user, string $code): array
    {
        if ($user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => ['Autentikasi dua faktor (2FA) sudah aktif pada akun Anda.'],
            ]);
        }

        if (blank($user->two_factor_secret)) {
            throw ValidationException::withMessages([
                'two_factor' => ['Silakan lakukan setup 2FA terlebih dahulu.'],
            ]);
        }

        $timestamp = $this->google2fa->verifyKeyNewer(
            $user->two_factor_secret,
            $code,
            $user->two_factor_last_timestamp ?? 0
        );

        if ($timestamp === false) {
            throw ValidationException::withMessages([
                'code' => ['Kode 2FA tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        [$plainCodes, $hashedCodes] = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at'   => now(),
            'two_factor_recovery_codes' => $hashedCodes,
            'two_factor_last_timestamp' => (int) $timestamp,
        ])->save();

        return [
            'recovery_codes' => $plainCodes,
        ];
    }

    public function createLoginChallenge(User $user): array
    {
        $token = Str::random(64);

        Cache::put(
            self::LOGIN_CHALLENGE_PREFIX . hash('sha256', $token),
            ['user_id' => $user->id, 'attempts' => 0],
            now()->addSeconds(self::CHALLENGE_TTL_SECONDS)
        );

        return [
            'requires_2fa'       => true,
            'two_factor_token'   => $token,
            'expires_in_seconds' => self::CHALLENGE_TTL_SECONDS,
        ];
    }

    public function verifyLoginChallenge(string $twoFactorToken, ?string $code = null, ?string $recoveryCode = null): array
    {
        $cacheKey = self::LOGIN_CHALLENGE_PREFIX . hash('sha256', $twoFactorToken);
        $challenge = Cache::get($cacheKey);

        if (!is_array($challenge) || empty($challenge['user_id'])) {
            throw ValidationException::withMessages([
                'two_factor_token' => ['Sesi verifikasi 2FA tidak valid atau sudah kedaluwarsa. Silakan login ulang.'],
            ]);
        }

        /** @var User|null $user */
        $user = User::with('roles')->find($challenge['user_id']);
        if (!$user || !$user->hasTwoFactorEnabled()) {
            Cache::forget($cacheKey);

            throw ValidationException::withMessages([
                'two_factor_token' => ['Sesi verifikasi 2FA tidak valid. Silakan login ulang.'],
            ]);
        }

        $verification = $this->verifyUserSecondFactor($user, $code, $recoveryCode);

        if ($verification === null) {
            $attempts = ((int) ($challenge['attempts'] ?? 0)) + 1;

            if ($attempts >= self::MAX_CHALLENGE_ATTEMPTS) {
                Cache::forget($cacheKey);

                throw ValidationException::withMessages([
                    'code' => ['Terlalu banyak percobaan gagal. Silakan login ulang.'],
                ]);
            }

            Cache::put(
                $cacheKey,
                ['user_id' => $user->id, 'attempts' => $attempts],
                now()->addSeconds(self::CHALLENGE_TTL_SECONDS)
            );

            $errorField = filled($code) ? 'code' : 'recovery_code';
            $errorMessage = $errorField === 'code'
                ? 'Kode 2FA tidak valid atau sudah kedaluwarsa.'
                : 'Kode pemulihan tidak valid.';

            throw ValidationException::withMessages([
                $errorField => [$errorMessage],
            ]);
        }

        Cache::forget($cacheKey);
        $this->persistVerificationResult($user, $verification);

        $token = $user->createToken('auth_token')->plainTextToken;

        return [
            'user'  => $user,
            'role'  => $user->getRoleNames()->first(),
            'token' => $token,
        ];
    }

    public function disable(User $user, string $password, ?string $code = null, ?string $recoveryCode = null): void
    {
        if (!$user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => ['Autentikasi dua faktor (2FA) belum aktif pada akun Anda.'],
            ]);
        }

        if (!Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Password tidak sesuai.'],
            ]);
        }

        $verification = $this->verifyUserSecondFactor($user, $code, $recoveryCode);
        if ($verification === null) {
            $errorField = filled($code) ? 'code' : 'recovery_code';
            $errorMessage = $errorField === 'code'
                ? 'Kode 2FA tidak valid atau sudah kedaluwarsa.'
                : 'Kode pemulihan tidak valid.';

            throw ValidationException::withMessages([
                $errorField => [$errorMessage],
            ]);
        }

        $user->forceFill([
            'two_factor_secret'         => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at'   => null,
            'two_factor_last_timestamp' => null,
        ])->save();
    }

    public function regenerateRecoveryCodes(User $user, string $password): array
    {
        if (!$user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'two_factor' => ['Autentikasi dua faktor (2FA) belum aktif pada akun Anda.'],
            ]);
        }

        if (!Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['Password tidak sesuai.'],
            ]);
        }

        [$plainCodes, $hashedCodes] = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $hashedCodes,
        ])->save();

        return [
            'recovery_codes' => $plainCodes,
        ];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    private function generateRecoveryCodes(): array
    {
        $plainCodes = [];
        $hashedCodes = [];

        for ($i = 0; $i < self::RECOVERY_CODE_COUNT; $i++) {
            $plain = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plainCodes[] = $plain;
            $hashedCodes[] = Hash::make($plain);
        }

        return [$plainCodes, $hashedCodes];
    }

    /**
     * @return array{type: 'totp', timestamp: int}|array{type: 'recovery', index: int}|null
     */
    private function verifyUserSecondFactor(User $user, ?string $code, ?string $recoveryCode): ?array
    {
        if (filled($code)) {
            $timestamp = $this->google2fa->verifyKeyNewer(
                (string) $user->two_factor_secret,
                trim((string) $code),
                $user->two_factor_last_timestamp ?? 0
            );

            return $timestamp !== false
                ? ['type' => 'totp', 'timestamp' => (int) $timestamp]
                : null;
        }

        if (filled($recoveryCode)) {
            $normalized = strtoupper(trim((string) $recoveryCode));
            $storedCodes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];

            foreach ($storedCodes as $index => $hashedCode) {
                if (is_string($hashedCode) && Hash::check($normalized, $hashedCode)) {
                    return ['type' => 'recovery', 'index' => (int) $index];
                }
            }
        }

        return null;
    }

    /**
     * @param array{type: 'totp', timestamp: int}|array{type: 'recovery', index: int} $verification
     */
    private function persistVerificationResult(User $user, array $verification): void
    {
        if ($verification['type'] === 'totp') {
            $user->forceFill([
                'two_factor_last_timestamp' => $verification['timestamp'],
            ])->save();

            return;
        }

        $storedCodes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
        unset($storedCodes[$verification['index']]);

        $user->forceFill([
            'two_factor_recovery_codes' => array_values($storedCodes),
        ])->save();
    }
}
