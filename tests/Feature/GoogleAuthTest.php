<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        config([
            'services.google.client_id'             => 'test-client-id',
            'services.google.client_secret'         => 'test-client-secret',
            'services.google.redirect_uri'          => 'http://backend.test/api/auth/google/callback',
            'services.google.frontend_redirect_uri' => 'http://frontend.test/auth/google/callback',
        ]);
    }

    public function test_google_redirect_returns_authorization_url(): void
    {
        $response = $this->getJson('/api/auth/google/redirect');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['url']]);

        $url = $response->json('data.url');
        $this->assertIsString($url);
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $url);

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame('http://backend.test/api/auth/google/callback', $query['redirect_uri']);
        $this->assertSame('code', $query['response_type']);
        $this->assertNotEmpty($query['state']);
    }

    public function test_google_callback_creates_user_and_exchanges_code_for_token(): void
    {
        $this->fakeGoogleProfile();
        $state = $this->stateFromRedirect();

        $location = $this->callbackLocation($state);
        $this->assertStringStartsWith('http://frontend.test/auth/google/callback?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertArrayHasKey('code', $query);

        $response = $this->postJson('/api/auth/google/exchange', ['code' => $query['code']]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'google.user@example.com')
            ->assertJsonPath('data.user.role', RoleName::PENGHUNI_KOS->value)
            ->assertJsonStructure([
                'data' => [
                    'user'  => ['id', 'name', 'email', 'role'],
                    'token',
                ],
            ]);

        $user = User::where('email', 'google.user@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole(RoleName::PENGHUNI_KOS));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_google_login_links_existing_account_by_email_without_changing_role(): void
    {
        $existing = User::factory()->create(['email' => 'owner@example.com']);
        $existing->assignRole(RoleName::OWNER_KOS);

        $this->fakeGoogleProfile(email: 'owner@example.com');
        $state = $this->stateFromRedirect();

        $location = $this->callbackLocation($state);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->postJson('/api/auth/google/exchange', ['code' => $query['code']])
            ->assertOk()
            ->assertJsonPath('data.user.id', $existing->id);

        $existing->refresh();

        $this->assertSame('google-user-123', $existing->google_id);
        $this->assertTrue($existing->hasRole(RoleName::OWNER_KOS));
        $this->assertFalse($existing->hasRole(RoleName::PENGHUNI_KOS));
        $this->assertSame(1, User::count());
    }

    public function test_google_callback_rejects_invalid_state(): void
    {
        $response = $this->get('/api/auth/google/callback?code=test-code&state=invalid-state');

        $response->assertStatus(302);
        $location = $response->headers->get('Location');

        $this->assertIsString($location);
        $this->assertStringContainsString('error=google_failed', $location);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_redirect_returns_503_when_not_configured(): void
    {
        config([
            'services.google.client_id'     => null,
            'services.google.client_secret' => null,
            'services.google.redirect_uri'  => null,
        ]);

        $this->getJson('/api/auth/google/redirect')
            ->assertStatus(503)
            ->assertJsonPath('success', false);
    }

    private function stateFromRedirect(): string
    {
        $response = $this->getJson('/api/auth/google/redirect')->assertOk();
        $url = $response->json('data.url');

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $query['state'];
    }

    private function callbackLocation(string $state): string
    {
        $response = $this->get('/api/auth/google/callback?' . http_build_query([
            'code'  => 'google-auth-code',
            'state' => $state,
        ]));

        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertIsString($location);

        return $location;
    }

    private function fakeGoogleProfile(string $email = 'google.user@example.com'): void
    {
        Http::fake([
            'https://oauth2.googleapis.com/*'          => Http::response(['access_token' => 'google-access-token'], 200),
            'https://www.googleapis.com/oauth2/v3/*'   => Http::response([
                'sub'            => 'google-user-123',
                'email'          => $email,
                'email_verified' => true,
                'name'           => 'Google User',
            ], 200),
        ]);
    }
}
