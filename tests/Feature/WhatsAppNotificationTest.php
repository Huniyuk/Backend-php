<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Services\Contracts\WhatsAppNotificationServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $penghuni;
    protected User $otherOwner;
    protected Kost $kost;
    protected TagihanSewa $tagihan;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create([
            'phone_number' => '081234567890',
        ]);
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->otherOwner = User::factory()->create([
            'phone_number' => '081987654321',
        ]);
        $this->otherOwner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create([
            'name'         => 'Satriya Kumara',
            'phone_number' => '081244920204',
        ]);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kost Griya Asri Harmoni',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Harmoni No. 5',
            'harga'        => 1850000,
            'user_id'      => $this->owner->id,
        ]);

        $this->tagihan = TagihanSewa::create([
            'nomor_tagihan'             => 'TAG-202611-2849',
            'user_id'                   => $this->penghuni->id,
            'kost_id'                   => $this->kost->kost_id,
            'kamar_nomor'               => 'Kamar Deluxe #204',
            'periode_sewa_mulai'        => now()->startOfMonth(),
            'periode_sewa_selesai'      => now()->endOfMonth(),
            'jatuh_tempo'               => now()->addDays(7),
            'biaya_sewa'                => 1650000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 50000,
            'diskon'                    => 0,
            'total_tagihan'             => 1850000,
            'status'                    => 'menunggu_pembayaran',
        ]);
    }

    public function test_whatsapp_service_formats_indonesian_phone_number_correctly(): void
    {
        $waService = app(WhatsAppNotificationServiceInterface::class);

        $this->assertEquals('6281244920204', $waService->formatPhoneNumber('081244920204'));
        $this->assertEquals('6281244920204', $waService->formatPhoneNumber('+6281244920204'));
        $this->assertEquals('6281244920204', $waService->formatPhoneNumber('6281244920204'));
        $this->assertEquals('6281244920204', $waService->formatPhoneNumber('0812-4492-0204'));
        $this->assertNull($waService->formatPhoneNumber(''));
        $this->assertNull($waService->formatPhoneNumber(null));
    }

    public function test_whatsapp_service_generates_valid_deep_link_with_billing_details(): void
    {
        $waService = app(WhatsAppNotificationServiceInterface::class);
        $deepLink = $waService->generateDeepLinkTagihan($this->tagihan);

        $this->assertNotNull($deepLink);
        $this->assertStringStartsWith('https://wa.me/6281244920204?text=', $deepLink);
        $this->assertStringContainsString('TAG-202611-2849', urldecode($deepLink));
        $this->assertStringContainsString('1.850.000', urldecode($deepLink));
        $this->assertStringContainsString('Kamar Deluxe #204', urldecode($deepLink));
    }

    public function test_owner_can_trigger_kirim_whatsapp_endpoint(): void
    {
        $response = $this->actingAs($this->owner)
            ->postJson("/api/owner/invoices/{$this->tagihan->id}/send-whatsapp");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.target_phone', '6281244920204')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'target_phone',
                    'deep_link',
                    'is_sent_via_api',
                ],
            ]);

        $this->assertStringStartsWith('https://wa.me/6281244920204', $response->json('data.deep_link'));
    }

    public function test_owner_cannot_trigger_kirim_whatsapp_for_other_owner_bill(): void
    {
        $response = $this->actingAs($this->otherOwner)
            ->postJson("/api/owner/invoices/{$this->tagihan->id}/send-whatsapp");

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_whatsapp_link_is_present_in_tagihan_sewa_resource(): void
    {
        $response = $this->actingAs($this->owner)
            ->getJson("/api/owner/invoices/{$this->tagihan->id}");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'nomor_tagihan',
                    'whatsapp_link',
                ],
            ]);

        $this->assertNotNull($response->json('data.whatsapp_link'));
        $this->assertStringStartsWith('https://wa.me/6281244920204', $response->json('data.whatsapp_link'));
        $this->assertNotNull($response->json('data.wa_tracking'));
    }

    public function test_daily_reminder_sends_to_unpaid_bills_and_records_tracking(): void
    {
        $waService = app(WhatsAppNotificationServiceInterface::class);

        $this->assertNull($this->tagihan->wa_terkirim_pada);
        $this->assertEquals(0, $this->tagihan->wa_terkirim_count);

        $result = $waService->sendDailyReminders();

        $this->assertEquals(1, $result['total_dikirim']);
        $this->tagihan->refresh();
        $this->assertNotNull($this->tagihan->wa_terkirim_pada);
        $this->assertEquals(1, $this->tagihan->wa_terkirim_count);
        $this->assertTrue($this->tagihan->wa_terkirim_hari_ini);
    }

    public function test_daily_reminder_does_not_send_twice_on_the_same_day(): void
    {
        $waService = app(WhatsAppNotificationServiceInterface::class);

        $this->tagihan->update([
            'wa_terkirim_pada'  => now()->subMinutes(30),
            'wa_terkirim_count' => 1,
        ]);

        $result = $waService->sendDailyReminders();

        $this->assertEquals(0, $result['total_dikirim']);
        $this->tagihan->refresh();
        $this->assertEquals(1, $this->tagihan->wa_terkirim_count);
    }

    public function test_daily_reminder_sends_again_on_subsequent_days(): void
    {
        $waService = app(WhatsAppNotificationServiceInterface::class);

        $this->tagihan->update([
            'wa_terkirim_pada'  => now()->subDay()->setTime(9, 0),
            'wa_terkirim_count' => 1,
        ]);

        $result = $waService->sendDailyReminders();

        $this->assertEquals(1, $result['total_dikirim']);
        $this->tagihan->refresh();
        $this->assertEquals(2, $this->tagihan->wa_terkirim_count);
        $this->assertTrue($this->tagihan->wa_terkirim_hari_ini);
    }

    public function test_artisan_command_kirim_reminder_tagihan_wa(): void
    {
        $this->artisan('tagihan:kirim-reminder-wa')
            ->expectsOutputToContain('Proses selesai')
            ->assertSuccessful();

        $this->tagihan->refresh();
        $this->assertNotNull($this->tagihan->wa_terkirim_pada);
        $this->assertEquals(1, $this->tagihan->wa_terkirim_count);
    }
}
