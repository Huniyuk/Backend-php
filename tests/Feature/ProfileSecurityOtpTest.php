<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ProfileSecurityOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSecurityOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);
    }

    public function test_guest_cannot_request_security_otp(): void
    {
        $this->postJson('/api/auth/otp/send')->assertStatus(401);
    }

    public function test_authenticated_user_can_request_security_otp(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'tenant@huniyuk.com']);
        $user->assignRole(RoleName::PENGHUNI_KOS);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/send');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Kode OTP keamanan telah dikirim ke email Anda.',
            ]);

        $user->refresh();
        $this->assertNotNull($user->security_otp);
        $this->assertEquals(6, strlen($user->security_otp));
        $this->assertNotNull($user->security_otp_expires_at);

        Notification::assertSentTo($user, ProfileSecurityOtpNotification::class, function ($notification) use ($user) {
            return $notification->otp === $user->security_otp;
        });
    }

    public function test_request_security_otp_has_two_minute_cooldown(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        // Request pertama berhasil (200)
        $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/send')->assertStatus(200);

        // Request kedua langsung dicegat cooldown (429)
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/send');
        $response->assertStatus(429);
        $this->assertStringContainsString('Silakan tunggu', $response->json('message'));
    }

    public function test_verify_security_otp_fails_with_invalid_code(): void
    {
        $user = User::factory()->create([
            'security_otp'            => '123456',
            'security_otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/verify', [
            'otp' => '999999',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);
    }

    public function test_verify_security_otp_fails_when_expired(): void
    {
        $user = User::factory()->create([
            'security_otp'            => '123456',
            'security_otp_expires_at' => now()->subMinute(),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/verify', [
            'otp' => '123456',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);
    }

    public function test_verify_security_otp_grants_access(): void
    {
        $user = User::factory()->create([
            'security_otp'            => '123456',
            'security_otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/auth/otp/verify', [
            'otp' => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Kode OTP valid. Izin ubah password diberikan.',
                'data'    => [
                    'expires_in_minutes' => 15,
                ],
            ]);

        $user->refresh();
        $this->assertNull($user->security_otp);
        $this->assertNull($user->security_otp_expires_at);
        $this->assertTrue(Cache::has('otp_verified_user_' . $user->id));
    }

    public function test_user_can_access_profile_update_directly_without_otp(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->putJson('/api/auth/profile', [
                'name' => 'Direct New Name',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profil berhasil diperbarui.',
                'data'    => [
                    'name' => 'Direct New Name',
                ],
            ]);

        $user->refresh();
        $this->assertEquals('Direct New Name', $user->name);
    }

    public function test_tenant_can_update_profile_directly(): void
    {
        Storage::fake('public');

        $tenant = User::factory()->create([
            'name'         => 'Old Tenant',
            'email'        => 'old_tenant@huniyuk.com',
            'phone_number' => '081234567890',
        ]);
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $avatarFile = UploadedFile::fake()->image('profile.jpg', 200, 200);

        $response = $this->actingAs($tenant, 'sanctum')->post('/api/auth/profile', [
            '_method'      => 'PUT',
            'name'         => 'New Tenant Name',
            'email'        => 'new_tenant@huniyuk.com',
            'phone_number' => '089876543210',
            'avatar'       => $avatarFile,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profil berhasil diperbarui.',
                'data'    => [
                    'name'         => 'New Tenant Name',
                    'email'        => 'new_tenant@huniyuk.com',
                    'phone_number' => '089876543210',
                    'role'         => 'penghuni_kos',
                ],
            ]);

        $tenant->refresh();
        $this->assertEquals('New Tenant Name', $tenant->name);
        $this->assertEquals('new_tenant@huniyuk.com', $tenant->email);
        $this->assertEquals('089876543210', $tenant->phone_number);
        $this->assertNotNull($tenant->avatar);
        $this->assertStringEndsWith('.webp', $tenant->avatar);
        Storage::disk('public')->assertExists($tenant->avatar);
    }

    public function test_user_can_remove_avatar_by_sending_null(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/old.webp', 'old-avatar');

        $tenant = User::factory()->create([
            'email'  => 'remove_avatar@huniyuk.com',
            'avatar' => 'avatars/old.webp',
        ]);

        $response = $this->actingAs($tenant, 'sanctum')->putJson('/api/auth/profile', [
            'avatar' => null,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.avatar', null);

        $tenant->refresh();
        $this->assertNull($tenant->avatar);
        Storage::disk('public')->assertMissing('avatars/old.webp');
    }

    public function test_owner_can_update_profile_and_nama_kos(): void
    {
        $owner = User::factory()->create([
            'name'  => 'Owner Name',
            'email' => 'owner@huniyuk.com',
        ]);
        $owner->assignRole(RoleName::OWNER_KOS);

        $response = $this->actingAs($owner, 'sanctum')->putJson('/api/auth/profile', [
            'name'         => 'Updated Owner',
            'email'        => 'owner@huniyuk.com',
            'phone_number' => '081122334455',
            'nama_kos'     => 'Kost Huniyuk Asri',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profil berhasil diperbarui.',
                'data'    => [
                    'name'         => 'Updated Owner',
                    'role'         => 'owner_kos',
                    'nama_kos'     => 'Kost Huniyuk Asri',
                    'phone_number' => '081122334455',
                ],
            ]);

        $owner->refresh();
        $this->assertEquals('Kost Huniyuk Asri', $owner->kost->nama_kost);
    }

    public function test_user_can_update_only_name_without_other_fields(): void
    {
        $user = User::factory()->create([
            'name'         => 'Original Name',
            'email'        => 'original@huniyuk.com',
            'phone_number' => '081234567890',
        ]);

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/auth/profile', [
            'name' => 'Only Name Changed',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profil berhasil diperbarui.',
                'data'    => [
                    'name'         => 'Only Name Changed',
                    'email'        => 'original@huniyuk.com',
                    'phone_number' => '081234567890',
                ],
            ]);

        $user->refresh();
        $this->assertEquals('Only Name Changed', $user->name);
        $this->assertEquals('original@huniyuk.com', $user->email);
        $this->assertEquals('081234567890', $user->phone_number);
    }

    public function test_change_password_requires_otp_verification(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/change-password', [
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(403);
    }

    public function test_change_password_succeeds_with_otp_and_clears_cache(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        Cache::put('otp_verified_user_' . $user->id, true, now()->addMinutes(15));

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/auth/change-password', [
            'current_password'      => 'oldpassword123',
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Kata sandi berhasil diubah.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertFalse(Cache::has('otp_verified_user_' . $user->id));
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        Cache::put('otp_verified_user_' . $user->id, true, now()->addMinutes(15));

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/change-password', [
            'current_password'      => 'salah-total',
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('oldpassword123', $user->password));
    }

    public function test_change_password_requires_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        Cache::put('otp_verified_user_' . $user->id, true, now()->addMinutes(15));

        $this->actingAs($user, 'sanctum')->putJson('/api/auth/change-password', [
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');

        $user->refresh();
        $this->assertTrue(Hash::check('oldpassword123', $user->password));
    }
}
