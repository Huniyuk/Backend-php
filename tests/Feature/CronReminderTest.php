<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronReminderTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'cron-test-secret';

    protected User $owner;
    protected User $penghuni;
    protected TagihanSewa $tagihan;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.cron.secret' => self::SECRET]);

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create(['phone_number' => '081234567890']);
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create(['phone_number' => '081244920204']);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kost Cron Test',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Test No. 1',
            'harga'        => 1000000,
            'user_id'      => $this->owner->id,
        ]);

        $this->tagihan = TagihanSewa::create([
            'nomor_tagihan'             => 'TAG-CRON-0001',
            'user_id'                   => $this->penghuni->id,
            'kost_id'                   => $this->kost->kost_id,
            'kamar_nomor'               => 'Kamar 1',
            'periode_sewa_mulai'        => now()->startOfMonth(),
            'periode_sewa_selesai'      => now()->endOfMonth(),
            'jatuh_tempo'               => now()->addDays(7),
            'biaya_sewa'                => 1000000,
            'biaya_listrik_air'         => 0,
            'biaya_kebersihan_keamanan' => 0,
            'diskon'                    => 0,
            'total_tagihan'             => 1000000,
            'status'                    => 'menunggu_pembayaran',
        ]);
    }

    public function test_cron_reminder_rejects_request_without_secret(): void
    {
        $response = $this->getJson('/api/cron/reminder-wa');

        $response->assertStatus(403)->assertJson(['success' => false]);
        $this->assertNull($this->tagihan->fresh()->wa_terkirim_pada);
    }

    public function test_cron_reminder_rejects_request_with_wrong_secret(): void
    {
        $response = $this->getJson('/api/cron/reminder-wa', [
            'Authorization' => 'Bearer salah',
        ]);

        $response->assertStatus(403)->assertJson(['success' => false]);
        $this->assertNull($this->tagihan->fresh()->wa_terkirim_pada);
    }

    public function test_cron_reminder_denied_when_secret_is_not_configured(): void
    {
        config(['services.cron.secret' => null]);

        $response = $this->getJson('/api/cron/reminder-wa', [
            'Authorization' => 'Bearer ' . self::SECRET,
        ]);

        $response->assertStatus(403)->assertJson(['success' => false]);
        $this->assertNull($this->tagihan->fresh()->wa_terkirim_pada);
    }

    public function test_cron_reminder_runs_command_with_valid_secret(): void
    {
        $response = $this->getJson('/api/cron/reminder-wa', [
            'Authorization' => 'Bearer ' . self::SECRET,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertStringContainsString('Proses selesai', (string) $response->json('data.output'));

        $tagihan = $this->tagihan->fresh();
        $this->assertNotNull($tagihan->wa_terkirim_pada);
        $this->assertEquals(1, $tagihan->wa_terkirim_count);
    }

    public function test_cron_generate_tagihan_rejects_request_without_secret(): void
    {
        $response = $this->getJson('/api/cron/generate-tagihan');

        $response->assertStatus(403)->assertJson(['success' => false]);
    }

    public function test_cron_generate_tagihan_runs_command_with_valid_secret(): void
    {
        $response = $this->getJson('/api/cron/generate-tagihan', [
            'Authorization' => 'Bearer ' . self::SECRET,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertStringContainsString('Proses selesai', (string) $response->json('data.output'));
    }
}
