<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateTagihanBerkalaTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create([
            'phone_number' => '081244920204',
        ]);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kos Mawar Indah',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Mawar No. 5',
            'user_id'      => $this->owner->id,
        ]);
    }

    public function test_auto_generate_tagihan_when_lease_is_about_to_end(): void
    {
        $selesai = now()->addDays(5)->startOfDay();
        $mulai = $selesai->copy()->subMonth()->addDay();

        $tagihanLunas = TagihanSewa::create([
            'user_id'                   => $this->penghuni->id,
            'kost_id'                   => $this->kost->kost_id,
            'kamar_nomor'               => 'Kamar 101',
            'periode_sewa_mulai'        => $mulai->toDateString(),
            'periode_sewa_selesai'      => $selesai->toDateString(),
            'jatuh_tempo'               => $selesai->copy()->subDays(3),
            'biaya_sewa'                => 1500000,
            'biaya_listrik_air'         => 100000,
            'biaya_kebersihan_keamanan' => 50000,
            'diskon'                    => 0,
            'total_tagihan'             => 1650000,
            'status'                    => StatusTagihan::LUNAS->value,
            'auto_debit'                => true,
        ]);

        $this->artisan('tagihan:generate-berkala --days=7')
            ->expectsOutputToContain('1 tagihan baru berhasil diterbitkan')
            ->assertSuccessful();

        $expectedNextMulai = $selesai->copy()->addDay()->toDateString();

        $tagihanBaru = TagihanSewa::where('kamar_nomor', 'Kamar 101')
            ->where('status', StatusTagihan::MENUNGGU_PEMBAYARAN->value)
            ->first();

        $this->assertNotNull($tagihanBaru);
        $this->assertEquals($this->penghuni->id, $tagihanBaru->user_id);
        $this->assertEquals($this->kost->kost_id, $tagihanBaru->kost_id);
        $this->assertEquals($expectedNextMulai, $tagihanBaru->periode_sewa_mulai->format('Y-m-d'));
        $this->assertEquals(1650000, $tagihanBaru->total_tagihan);
        $this->assertTrue((bool) $tagihanBaru->auto_debit);

        $this->assertDatabaseCount('tagihan_sewa', 2);
    }

    public function test_does_not_generate_duplicate_tagihan_if_next_period_already_exists(): void
    {
        $selesai = now()->addDays(3)->startOfDay();
        $mulai = $selesai->copy()->subMonth()->addDay();

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 102',
            'periode_sewa_mulai'   => $mulai->toDateString(),
            'periode_sewa_selesai' => $selesai->toDateString(),
            'jatuh_tempo'          => $selesai,
            'biaya_sewa'           => 1200000,
            'status'               => StatusTagihan::LUNAS->value,
        ]);

        // Tagihan bulan berikutnya sudah terbit lebih dulu
        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 102',
            'periode_sewa_mulai'   => $selesai->copy()->addDay()->toDateString(),
            'periode_sewa_selesai' => $selesai->copy()->addMonth()->toDateString(),
            'jatuh_tempo'          => $selesai->copy()->addDay(),
            'biaya_sewa'           => 1200000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $this->assertDatabaseCount('tagihan_sewa', 2);

        $this->artisan('tagihan:generate-berkala --days=7')
            ->expectsOutputToContain('0 tagihan baru berhasil diterbitkan')
            ->assertSuccessful();

        $this->assertDatabaseCount('tagihan_sewa', 2);
    }

    public function test_does_not_generate_if_lease_end_is_still_far(): void
    {
        $selesai = now()->addDays(25)->startOfDay();
        $mulai = $selesai->copy()->subMonth();

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 103',
            'periode_sewa_mulai'   => $mulai->toDateString(),
            'periode_sewa_selesai' => $selesai->toDateString(),
            'jatuh_tempo'          => $selesai,
            'biaya_sewa'           => 1200000,
            'status'               => StatusTagihan::LUNAS->value,
        ]);

        $this->artisan('tagihan:generate-berkala --days=7')
            ->expectsOutputToContain('0 tagihan baru berhasil diterbitkan')
            ->assertSuccessful();

        $this->assertDatabaseCount('tagihan_sewa', 1);
    }

    public function test_does_not_generate_if_previous_tagihan_is_unpaid(): void
    {
        $selesai = now()->addDays(4)->startOfDay();
        $mulai = $selesai->copy()->subMonth();

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 104',
            'periode_sewa_mulai'   => $mulai->toDateString(),
            'periode_sewa_selesai' => $selesai->toDateString(),
            'jatuh_tempo'          => $selesai,
            'biaya_sewa'           => 1200000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $this->artisan('tagihan:generate-berkala --days=7')
            ->expectsOutputToContain('0 tagihan baru berhasil diterbitkan')
            ->assertSuccessful();

        $this->assertDatabaseCount('tagihan_sewa', 1);
    }
}
