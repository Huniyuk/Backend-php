<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    public function test_contact_message_sends_email_to_huniyuk_email(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'source' => 'Instagram',
            'message' => 'Halo tim <script>alert(1)</script> HuniYuk, saya ingin tanya kamar kos di area Bandung.',
        ];

        $response = $this->postJson('/api/contact', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pesan berhasil dikirim! Tim HuniYuk akan segera menghubungi Anda.',
                'data' => [
                    'name' => 'Budi Santoso',
                    'email' => 'budi@example.com',
                    'phone' => '081234567890',
                    'source' => 'Instagram',
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['name', 'email', 'phone', 'source', 'submitted_at'],
            ]);

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
            $rendered = $mail->render();

            return $mail->hasTo('huniyukk@gmail.com')
                && $mail->hasReplyTo('budi@example.com', 'Budi Santoso')
                && str_contains($mail->envelope()->subject, 'Budi Santoso')
                && str_contains($rendered, 'Budi Santoso')
                && str_contains($rendered, 'budi@example.com')
                && str_contains($rendered, '081234567890')
                && str_contains($rendered, 'https://wa.me/6281234567890')
                && str_contains($rendered, 'Instagram')
                && str_contains($rendered, '&lt;script&gt;alert(1)&lt;/script&gt;')
                && !str_contains($rendered, '<script>alert(1)</script>');
        });
    }

    public function test_contact_message_works_without_optional_source(): void
    {
        Mail::fake();

        $responseEmptySource = $this->postJson('/api/contact', [
            'name' => 'Siti Aminah',
            'email' => 'siti@example.com',
            'phone' => '+62 812-3456-7890',
            'source' => '',
            'message' => 'Saya ingin menanyakan proses verifikasi kamar kos.',
        ]);

        $responseEmptySource->assertStatus(200)
            ->assertJsonPath('data.source', null);

        $responseOmittedSource = $this->postJson('/api/contact', [
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'phone' => '6281398765432',
            'message' => 'Apakah tersedia kemitraan untuk pemilik kos baru?',
        ]);

        $responseOmittedSource->assertStatus(200)
            ->assertJsonPath('data.source', null);

        Mail::assertSent(ContactMessageMail::class, 2);
    }

    public function test_contact_message_works_on_v1_route(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/v1/contact', [
            'name' => 'Rina Putri',
            'email' => 'rina@example.com',
            'phone' => '083812345678',
            'source' => 'Pencarian Google',
            'message' => 'Mohon info ketersediaan kamar kos dekat kampus.',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) {
            return $mail->hasTo('huniyukk@gmail.com')
                && $mail->hasReplyTo('rina@example.com', 'Rina Putri');
        });
    }

    public function test_contact_message_validation_fails_for_invalid_payload(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/contact', [
            'name' => '',
            'email' => 'bukan-email',
            'phone' => '12345',
            'message' => 'pendek',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'message']);

        Mail::assertNothingSent();
    }

    public function test_contact_message_is_rate_limited(): void
    {
        Mail::fake();

        $payload = [
            'name' => 'User Rate Limit',
            'email' => 'ratelimit@example.com',
            'phone' => '081234567890',
            'source' => 'Lainnya',
            'message' => 'Pesan uji coba rate limiting kontak kami.',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/contact', $payload)->assertStatus(200);
        }

        $this->postJson('/api/contact', $payload)->assertStatus(429);
    }
}
