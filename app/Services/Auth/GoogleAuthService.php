<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Models\User;
use App\Repositories\Interfaces\AuthRepositoryInterface;
use App\Services\Contracts\Auth\GoogleAuthServiceInterface;
use App\Services\Contracts\Auth\TwoFactorAuthServiceInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GoogleAuthService implements GoogleAuthServiceInterface
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const USERINFO_URL = 'https://www.googleapis.com/oauth2/v3/userinfo';

    private const STATE_PREFIX = 'google_oauth_state:';

    private const CODE_PREFIX = 'google_login_code:';

    public function __construct(
        protected AuthRepositoryInterface $authRepository,
        protected TwoFactorAuthServiceInterface $twoFactorAuth
    ) {}

    public function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect_uri'));
    }

    public function redirectUrl(?string $mobileRedirectUri = null): string
    {
        $this->ensureConfigured();

        $validatedMobileUri = null;
        if (is_string($mobileRedirectUri)) {
            $trimmed = trim($mobileRedirectUri);
            if ($trimmed === 'huniyuk://auth/google/callback' || str_starts_with($trimmed, 'huniyuk://auth/google/callback?')) {
                $validatedMobileUri = 'huniyuk://auth/google/callback';
            }
        }

        $googleRedirectUri = $validatedMobileUri !== null && filled(config('app.url'))
            ? rtrim((string) config('app.url'), '/') . '/api/auth/google/callback'
            : (string) config('services.google.redirect_uri');

        $state = $validatedMobileUri !== null
            ? 'mob_' . Str::random(60)
            : Str::random(64);
        Cache::put(
            self::STATE_PREFIX . hash('sha256', $state),
            [
                'valid'               => true,
                'redirect_uri'        => $validatedMobileUri,
                'google_redirect_uri' => $googleRedirectUri,
            ],
            now()->addMinutes(10)
        );

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id'     => config('services.google.client_id'),
            'redirect_uri'  => $googleRedirectUri,
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);
    }

    public function resolveFrontendCallbackUrl(?string $state = null): string
    {
        if (is_string($state) && $state !== '') {
            if (str_starts_with($state, 'mob_')) {
                return 'huniyuk://auth/google/callback';
            }

            $stateData = Cache::get(self::STATE_PREFIX . hash('sha256', $state));
            if (is_array($stateData) && !empty($stateData['redirect_uri']) && is_string($stateData['redirect_uri'])) {
                return $stateData['redirect_uri'];
            }
        }

        return $this->frontendCallbackUrl();
    }

    public function handleCallback(string $code, string $state): string
    {
        $this->ensureConfigured();

        $stateKey = self::STATE_PREFIX . hash('sha256', $state);
        $stateData = Cache::pull($stateKey);
        $isValid = $stateData === true || (is_array($stateData) && ($stateData['valid'] ?? false) === true);
        if (!$isValid) {
            throw ValidationException::withMessages([
                'state' => ['Sesi login Google tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $googleRedirectUri = is_array($stateData) && !empty($stateData['google_redirect_uri']) && is_string($stateData['google_redirect_uri'])
            ? $stateData['google_redirect_uri']
            : (string) config('services.google.redirect_uri');

        $accessToken = $this->exchangeGoogleCode($code, $googleRedirectUri);
        $profile = $this->fetchGoogleProfile($accessToken);

        // Samakan dengan penyimpanan (lowercase) agar pencarian email cocok
        // di Postgres yang case-sensitive.
        $email = mb_strtolower(trim((string) ($profile['email'] ?? '')));
        if ($email === '' || !filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Email Google belum terverifikasi.');
        }

        $user = DB::transaction(fn (): User => $this->findOrCreateUser($profile, $email));
        $loginCode = Str::random(64);

        Cache::put(
            self::CODE_PREFIX . hash('sha256', $loginCode),
            $user->id,
            now()->addMinutes(2)
        );

        return $loginCode;
    }

    public function exchangeCode(string $code): array
    {
        $cacheKey = self::CODE_PREFIX . hash('sha256', $code);
        $userId = Cache::pull($cacheKey);

        if (!$userId) {
            throw ValidationException::withMessages([
                'code' => ['Kode login Google tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $user = User::with('roles')->find($userId);
        if (!$user) {
            throw ValidationException::withMessages([
                'code' => ['Akun pengguna tidak ditemukan.'],
            ]);
        }

        if ($user->isPendingApproval()) {
            throw ValidationException::withMessages([
                'code' => ['Akun pemilik kos Anda masih menunggu persetujuan admin. Anda baru dapat masuk setelah admin mengonfirmasi pendaftaran.'],
            ]);
        }

        if ($user->isRejected()) {
            $reason = trim((string) ($user->rejection_reason ?? ''));
            throw ValidationException::withMessages([
                'code' => [$reason !== ''
                    ? "Pendaftaran pemilik kos Anda ditolak: {$reason}"
                    : 'Pendaftaran pemilik kos Anda ditolak oleh admin.'],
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

    public function frontendCallbackUrl(): string
    {
        return (string) config(
            'services.google.frontend_redirect_uri',
            rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/') . '/auth/google/callback'
        );
    }

    private function exchangeGoogleCode(string $code, ?string $redirectUri = null): string
    {
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(15)
            ->post(self::TOKEN_URL, [
                'code'          => $code,
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri'  => $redirectUri ?: config('services.google.redirect_uri'),
                'grant_type'    => 'authorization_code',
            ]);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal menukar kode otorisasi Google.');
        }

        $accessToken = trim((string) $response->json('access_token'));
        if ($accessToken === '') {
            throw new RuntimeException('Google tidak mengirim access token.');
        }

        return $accessToken;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchGoogleProfile(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->get(self::USERINFO_URL);

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mengambil profil Google.');
        }

        return (array) $response->json();
    }

    /**
     * @param array<string, mixed> $profile
     */
    private function findOrCreateUser(array $profile, string $email): User
    {
        $googleId = trim((string) ($profile['sub'] ?? ''));
        if ($googleId === '') {
            throw new RuntimeException('Google ID tidak ditemukan.');
        }

        /** @var User|null $user */
        $user = User::with('roles')
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            $user->forceFill([
                'google_id'         => $googleId,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            if ($user->roles->isEmpty()) {
                $user->assignRole(RoleName::PENGHUNI_KOS);
            }

            return $user->fresh('roles');
        }

        /** @var User $user */
        $user = $this->authRepository->create([
            'name'      => trim((string) ($profile['name'] ?? 'Pengguna Google')) ?: 'Pengguna Google',
            'email'     => $email,
            'google_id' => $googleId,
            'password'  => Str::random(64),
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole(RoleName::PENGHUNI_KOS);

        return $user->fresh('roles');
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Login Google belum dikonfigurasi.');
        }
    }
}
