<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->google2fa = new Google2FA();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);
    }

    private function createUser(array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'email'    => 'user@example.com',
            'password' => Hash::make('secret123'),
        ], $overrides));

        $user->assignRole(RoleName::PENGHUNI_KOS);

        return $user;
    }

    /**
     * @return array{secret: string, recovery_codes: array<int, string>}
     */
    private function enableTwoFactorForUser(User $user): array
    {
        $authToken = $user->createToken('test-setup')->plainTextToken;

        $setupResponse = $this->withToken($authToken)
            ->postJson('/api/auth/2fa/setup');

        $setupResponse->assertStatus(200);
        $secret = $setupResponse->json('data.secret');

        $confirmResponse = $this->withToken($authToken)
            ->postJson('/api/auth/2fa/confirm', [
                'code' => $this->google2fa->getCurrentOtp($secret),
            ]);

        $confirmResponse->assertStatus(200);
        $user->refresh();

        return [
            'secret'         => $secret,
            'recovery_codes' => $confirmResponse->json('data.recovery_codes'),
        ];
    }

    public function test_user_can_setup_2fa_and_secret_is_hidden_in_me_endpoint(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/setup');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['secret', 'qr_code_url'],
            ]);

        $this->assertStringStartsWith('otpauth://totp/', $response->json('data.qr_code_url'));

        $meResponse = $this->actingAs($user->fresh(), 'sanctum')
            ->getJson('/api/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('data.two_factor_enabled', false)
            ->assertJsonMissingPath('data.two_factor_secret')
            ->assertJsonMissingPath('data.two_factor_recovery_codes');
    }

    public function test_user_can_confirm_2fa_with_valid_code_and_fails_with_invalid_code(): void
    {
        $user = $this->createUser();

        $setupResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/setup');
        $secret = $setupResponse->json('data.secret');

        $failResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/confirm', ['code' => '000000']);

        $failResponse->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $confirmResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/confirm', [
                'code' => $this->google2fa->getCurrentOtp($secret),
            ]);

        $confirmResponse->assertStatus(200)
            ->assertJsonCount(8, 'data.recovery_codes');

        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $meResponse = $this->actingAs($user->fresh(), 'sanctum')
            ->getJson('/api/auth/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('data.two_factor_enabled', true);
    }

    public function test_login_requires_2fa_challenge_and_temp_token_cannot_access_protected_routes(): void
    {
        $user = $this->createUser();
        $this->enableTwoFactorForUser($user);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('data.requires_2fa', true)
            ->assertJsonStructure([
                'data' => ['requires_2fa', 'two_factor_token', 'expires_in_seconds'],
            ])
            ->assertJsonMissingPath('data.token');

        $twoFactorToken = $loginResponse->json('data.two_factor_token');

        $this->app['auth']->forgetGuards();

        $this->withToken($twoFactorToken)
            ->getJson('/api/auth/me')
            ->assertStatus(401);
    }

    public function test_user_can_verify_login_with_valid_totp_code(): void
    {
        $user = $this->createUser();
        ['secret' => $secret] = $this->enableTwoFactorForUser($user);

        // Simulasikan kode dari jendela 30 detik berikutnya setelah konfirmasi setup.
        $user->refresh();
        $user->forceFill([
            'two_factor_last_timestamp' => $user->two_factor_last_timestamp - 1,
        ])->save();

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $twoFactorToken = $loginResponse->json('data.two_factor_token');

        $verifyResponse = $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $twoFactorToken,
            'code'             => $this->google2fa->getCurrentOtp($secret),
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email', 'two_factor_enabled'],
                    'token',
                ],
            ])
            ->assertJsonPath('data.user.two_factor_enabled', true);

        $accessToken = $verifyResponse->json('data.token');

        $this->app['auth']->forgetGuards();

        $this->withToken($accessToken)
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_replay_protection_blocks_reusing_two_factor_token_and_same_totp_window(): void
    {
        $user = $this->createUser();
        ['secret' => $secret] = $this->enableTwoFactorForUser($user);

        // Langsung login di jendela 30 detik yang sama setelah confirm() harus menolak kode TOTP yang sama.
        $loginOne = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $sameWindowAttempt = $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $loginOne->json('data.two_factor_token'),
            'code'             => $this->google2fa->getCurrentOtp($secret),
        ]);

        $sameWindowAttempt->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        // Simulasikan jendela 30 detik berikutnya lalu pakai two_factor_token sekali; pemakaian ulang harus ditolak.
        $user->refresh();
        $user->forceFill([
            'two_factor_last_timestamp' => $user->two_factor_last_timestamp - 1,
        ])->save();

        $token = $loginOne->json('data.two_factor_token');
        $otp = $this->google2fa->getCurrentOtp($secret);

        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $token,
            'code'             => $otp,
        ])->assertStatus(200);

        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $token,
            'code'             => $otp,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['two_factor_token']);
    }

    public function test_user_can_verify_login_with_recovery_code_once(): void
    {
        $user = $this->createUser();
        ['recovery_codes' => $recoveryCodes] = $this->enableTwoFactorForUser($user);
        $recoveryCode = $recoveryCodes[0];

        $loginOne = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $verifyResponse = $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $loginOne->json('data.two_factor_token'),
            'recovery_code'    => $recoveryCode,
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonStructure(['data' => ['user', 'token']]);

        // Recovery code yang sama tidak boleh bisa dipakai lagi pada login berikutnya.
        $loginTwo = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $loginTwo->json('data.two_factor_token'),
            'recovery_code'    => $recoveryCode,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['recovery_code']);
    }

    public function test_brute_force_attempts_invalidate_two_factor_token(): void
    {
        $user = $this->createUser();
        ['secret' => $secret] = $this->enableTwoFactorForUser($user);

        $user->refresh();
        $user->forceFill([
            'two_factor_last_timestamp' => $user->two_factor_last_timestamp - 1,
        ])->save();

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $twoFactorToken = $loginResponse->json('data.two_factor_token');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/2fa/verify-login', [
                'two_factor_token' => $twoFactorToken,
                'code'             => '000000',
            ])->assertStatus(422);
        }

        // Setelah 5x gagal, token hangus meskipun percobaan ke-6 memakai kode yang benar.
        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $twoFactorToken,
            'code'             => $this->google2fa->getCurrentOtp($secret),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['two_factor_token']);
    }

    public function test_user_can_regenerate_recovery_codes_and_old_codes_become_invalid(): void
    {
        $user = $this->createUser();
        ['recovery_codes' => $oldCodes] = $this->enableTwoFactorForUser($user);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/recovery-codes', ['password' => 'wrong-password'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $regenResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/recovery-codes', ['password' => 'secret123']);

        $regenResponse->assertStatus(200)
            ->assertJsonCount(8, 'data.recovery_codes');

        $newCodes = $regenResponse->json('data.recovery_codes');
        $this->assertNotEquals($oldCodes, $newCodes);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $loginResponse->json('data.two_factor_token'),
            'recovery_code'    => $oldCodes[0],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['recovery_code']);

        $this->postJson('/api/auth/2fa/verify-login', [
            'two_factor_token' => $loginResponse->json('data.two_factor_token'),
            'recovery_code'    => $newCodes[0],
        ])->assertStatus(200);
    }

    public function test_user_can_disable_2fa_and_login_returns_token_directly(): void
    {
        $user = $this->createUser();
        ['secret' => $secret] = $this->enableTwoFactorForUser($user);

        $user->refresh();
        $user->forceFill([
            'two_factor_last_timestamp' => $user->two_factor_last_timestamp - 1,
        ])->save();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/disable', [
                'password' => 'wrong-password',
                'code'     => $this->google2fa->getCurrentOtp($secret),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/auth/2fa/disable', [
                'password' => 'secret123',
                'code'     => $this->google2fa->getCurrentOtp($secret),
            ])
            ->assertStatus(200);

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonStructure(['data' => ['user', 'token']])
            ->assertJsonMissingPath('data.requires_2fa');
    }
}
