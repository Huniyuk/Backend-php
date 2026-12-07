<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RefactorVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $otherOwner;
    protected User $penghuni;
    protected User $unrelatedPenghuni;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create(['name' => 'Pemilik Kost A']);
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->otherOwner = User::factory()->create(['name' => 'Pemilik Kost B']);
        $this->otherOwner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create(['name' => 'Penghuni Aktif']);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->unrelatedPenghuni = User::factory()->create(['name' => 'Penghuni Lain']);
        $this->unrelatedPenghuni->assignRole(RoleName::PENGHUNI_KOS);
    }

    public function test_owner_can_update_kost_by_route_id_and_view_owner_kost_relations(): void
    {
        $createRes = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-kost', [
                'nama_kost'    => 'Kost Harmoni',
                'jumlah_kamar' => 10,
                'status_kamar' => 'tersedia',
                'harga'        => 1200000,
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.owner.id', $this->owner->id)
            ->assertJsonPath('data.owner.name', 'Pemilik Kost A');

        $kostId = $createRes->json('data.id');

        $this->assertDatabaseHas('owner_kost', [
            'user_id' => $this->owner->id,
            'kost_id' => $kostId,
        ]);

        $updateRes = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update-kost/{$kostId}", [
                'nama_kost' => 'Kost Harmoni Updated',
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.nama_kost', 'Kost Harmoni Updated');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/kost-owner')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $kostId)
            ->assertJsonPath('data.0.nama_kost', 'Kost Harmoni Updated');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/relasi-kost')
            ->assertStatus(200)
            ->assertJsonPath('data.0.user_id', $this->owner->id)
            ->assertJsonPath('data.0.owner.name', 'Pemilik Kost A')
            ->assertJsonPath('data.0.kost_id', $kostId)
            ->assertJsonPath('data.0.nama_kost', 'Kost Harmoni Updated');
    }

    public function test_rent_approve_notification_and_tenant_reservation_flow(): void
    {
        $kost = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Sejahtera',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'harga'        => 1500000,
        ]);

        $kamar = Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar 101',
            'nomor_kamar'          => '101',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        $rentRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/rent/{$kost->kost_id}", [
                'tanggal_masuk' => '01/12/2026',
                'durasi_bulan'  => 2,
            ]);

        $rentRes->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.kamar_id', null);

        $rentId = $rentRes->json('data.id');

        // Owner wajib memilih kamar saat menyetujui reservasi.
        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status' => 'disetujui',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $approveRes = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status'   => 'disetujui',
                'kamar_id' => $kamar->kamar_id,
            ]);

        $approveRes->assertStatus(200)
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id);

        $notifRes = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/notifications');

        $notifRes->assertStatus(200);
        $notif = collect($notifRes->json('data'))->firstWhere('badge.tipe', 'booking_disetujui');
        $this->assertNotNull($notif);
        $this->assertEquals("/api/tenant/reservations/{$rentId}", $notif['data_tambahan']['reservation_url']);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/reservations')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $rentId)
            ->assertJsonPath('data.0.status', 'disetujui');

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/reservations/{$rentId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $rentId)
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.tagihan.status', StatusTagihan::MENUNGGU_PEMBAYARAN->value);
    }

    public function test_tenant_cannot_rent_full_kost(): void
    {
        $kostPenuh = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Penuh',
            'jumlah_kamar' => 5,
            'status_kamar' => 'penuh',
            'harga'        => 1000000,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/rent/{$kostPenuh->kost_id}", [
                'tanggal_masuk' => '01/12/2026',
                'durasi_bulan'  => 1,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_owner_and_admin_can_view_tenants_with_proper_scoping(): void
    {
        $ownerKost = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Owner A',
            'jumlah_kamar' => 4,
            'status_kamar' => 'tersedia',
        ]);

        $otherKost = Kost::create([
            'user_id'      => $this->otherOwner->id,
            'nama_kost'    => 'Kost Owner B',
            'jumlah_kamar' => 4,
            'status_kamar' => 'tersedia',
        ]);

        KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $ownerKost->kost_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1000000,
            'status'         => 'disetujui',
        ]);

        KostUser::create([
            'user_id'        => $this->unrelatedPenghuni->id,
            'kost_id'        => $otherKost->kost_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1000000,
            'status'         => 'disetujui',
        ]);

        $ownerList = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/tenants');

        $ownerList->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->penghuni->id);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/tenants/{$this->unrelatedPenghuni->id}")
            ->assertStatus(404);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/tenants')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_owner_can_view_payment_history_for_owned_kosts(): void
    {
        $kost = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Riwayat',
            'jumlah_kamar' => 4,
            'status_kamar' => 'tersedia',
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kost->kost_id,
            'kamar_nomor'          => '102',
            'periode_sewa_mulai'   => '2026-11-01',
            'periode_sewa_selesai' => '2026-11-30',
            'jatuh_tempo'          => now(),
            'biaya_sewa'           => 1500000,
            'total_tagihan'        => 1500000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now(),
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/tagihan/riwayat')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('statistik.total_akumulasi', 1500000)
            ->assertJsonPath('statistik.total_kuitansi', 1);
    }

    public function test_owner_only_room_assignment_rejects_wrong_room_and_restores_stock_on_rejection(): void
    {
        $kost = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Owner Only',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'harga'        => 1000000,
        ]);

        $kamar = Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar A',
            'nomor_kamar'          => 'A-01',
            'harga_sewa_per_bulan' => 1000000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);

        $otherKost = Kost::create([
            'user_id'      => $this->otherOwner->id,
            'nama_kost'    => 'Kost Lain',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
        ]);

        $otherKamar = Kamar::create([
            'kost_id'              => $otherKost->kost_id,
            'nama_kamar'           => 'Kamar Lain',
            'nomor_kamar'          => 'L-01',
            'harga_sewa_per_bulan' => 900000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);

        $rentRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/rent/{$kost->kost_id}", [
                'tanggal_masuk' => '01/12/2026',
                'durasi_bulan'  => 1,
            ])
            ->assertStatus(201);

        $rentId = $rentRes->json('data.id');

        // Kamar dari kost lain tidak boleh dipakai.
        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status'   => 'disetujui',
                'kamar_id' => $otherKamar->kamar_id,
            ])
            ->assertStatus(422);

        $approveRes = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status'   => 'disetujui',
                'kamar_id' => $kamar->kamar_id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id);

        $tagihanId = $approveRes->json('data.tagihan_id');
        $this->assertNotEmpty($tagihanId);

        $this->assertDatabaseHas('kamar', [
            'kamar_id'  => $kamar->kamar_id,
            'sisa_unit' => 0,
        ]);

        // Menyetujui ulang dengan kamar yang sama harus idempoten: tidak error
        // dan stok tidak berkurang dua kali.
        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status'   => 'disetujui',
                'kamar_id' => $kamar->kamar_id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id);

        $this->assertDatabaseHas('kamar', [
            'kamar_id'  => $kamar->kamar_id,
            'sisa_unit' => 0,
        ]);

        // Ditolak setelah disetujui -> stok kembali dan tagihan dibatalkan.
        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$rentId}", [
                'status'           => 'ditolak',
                'alasan_penolakan' => 'Kamar dialihkan ke penyewa lain.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'ditolak');

        $this->assertDatabaseHas('kamar', [
            'kamar_id'  => $kamar->kamar_id,
            'sisa_unit' => 1,
        ]);

        $this->assertDatabaseHas('tagihan_sewa', [
            'id'     => $tagihanId,
            'status' => StatusTagihan::BATAL->value,
        ]);
    }
}
