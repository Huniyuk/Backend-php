<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_sends_otp_notification(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'user@huniyuk.com',
        ]);

        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'user@huniyuk.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Kode OTP untuk reset password telah dikirim ke email Anda.',
            ]);

        $user->refresh();
        $this->assertNotNull($user->password_reset_otp);
        $this->assertEquals(6, strlen($user->password_reset_otp));

        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notification) use ($user) {
            return $notification->otp === $user->password_reset_otp;
        });
    }

    public function test_forgot_password_fails_for_unregistered_email(): void
    {
        $response = $this->postJson('/api/auth/forgot-password', [
            'email' => 'unknown@huniyuk.com',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_verify_reset_otp_succeeds_with_valid_otp(): void
    {
        User::factory()->create([
            'email'                         => 'user@huniyuk.com',
            'password_reset_otp'            => '123456',
            'password_reset_otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->postJson('/api/auth/verify-reset-otp', [
            'email' => 'user@huniyuk.com',
            'otp'   => '123456',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Kode OTP valid.',
            ]);
    }

    public function test_verify_reset_otp_fails_with_invalid_otp(): void
    {
        User::factory()->create([
            'email'                         => 'user@huniyuk.com',
            'password_reset_otp'            => '123456',
            'password_reset_otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->postJson('/api/auth/verify-reset-otp', [
            'email' => 'user@huniyuk.com',
            'otp'   => '999999',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);
    }

    public function test_verify_reset_otp_fails_when_expired(): void
    {
        User::factory()->create([
            'email'                         => 'user@huniyuk.com',
            'password_reset_otp'            => '123456',
            'password_reset_otp_expires_at' => now()->subMinute(),
        ]);

        $response = $this->postJson('/api/auth/verify-reset-otp', [
            'email' => 'user@huniyuk.com',
            'otp'   => '123456',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);
    }

    public function test_reset_password_with_valid_otp_updates_password_and_clears_otp(): void
    {
        $user = User::factory()->create([
            'email'                         => 'user@huniyuk.com',
            'password'                      => 'oldpassword123',
            'password_reset_otp'            => '654321',
            'password_reset_otp_expires_at' => now()->addMinutes(10),
        ]);

        $response = $this->postJson('/api/auth/reset-password', [
            'email'                 => 'user@huniyuk.com',
            'otp'                   => '654321',
            'password'              => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Password berhasil direset. Silakan login dengan password baru Anda.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertNull($user->password_reset_otp);
        $this->assertNull($user->password_reset_otp_expires_at);
    }
}
