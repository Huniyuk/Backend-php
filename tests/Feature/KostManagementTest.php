<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Informasi;
use App\Models\Kategori;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KostManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $penghuni;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);
    }

    public function test_owner_can_create_and_delete_kategori(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-category', [
                'nama_kategori' => 'Kost Putra',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Kategori berhasil ditambahkan.',
            ]);

        $kategoriId = $response->json('data.id');
        $this->assertDatabaseHas('kategori', [
            'kategori_id'   => $kategoriId,
            'nama_kategori' => 'Kost Putra',
        ]);

        $deleteRes = $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-category/{$kategoriId}");

        $deleteRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Kategori berhasil dihapus.',
            ]);
    }

    public function test_owner_cannot_create_kategori_with_invalid_data(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-category', []);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['nama_kategori']);
    }

    public function test_owner_can_create_kost(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Kost Putri']);

        $payload = [
            'nama_kost'    => 'Kost Melati',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Merdeka No. 10',
            'harga'        => 500000,
            'deskripsi'    => 'Kost nyaman dan aman',
            'kategori_id'  => $kategori->kategori_id,
        ];

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-kost', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Kost berhasil ditambahkan.',
            ]);

        $this->assertDatabaseHas('kosts', [
            'nama_kost' => 'Kost Melati',
            'user_id'   => $this->owner->id,
        ]);
    }

    public function test_owner_can_view_all_kosts_with_pagination(): void
    {
        Kost::create([
            'nama_kost'    => 'Kost Bunga',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/view-all');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'per_page', 'total']]);
    }

    public function test_owner_can_view_single_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Anggrek',
            'jumlah_kamar' => 8,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kost berhasil ditampilkan.',
            ]);
    }

    public function test_owner_can_update_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Lama',
            'jumlah_kamar' => 4,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $payload = [
            'kost_id'      => $kost->kost_id,
            'nama_kost'    => 'Kost Baru',
            'jumlah_kamar' => 6,
            'status_kamar' => 'penuh',
        ];

        $response = $this->actingAs($this->owner, 'sanctum')
            ->patchJson('/api/owner/update-kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Berhasil mengubah kost.',
            ]);

        $this->assertDatabaseHas('kosts', [
            'kost_id'   => $kost->kost_id,
            'nama_kost' => 'Kost Baru',
        ]);
    }

    public function test_owner_cannot_update_or_delete_other_owner_kost(): void
    {
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole(RoleName::OWNER_KOS);

        $kost = Kost::create([
            'nama_kost'    => 'Kost Milik Owner Lain',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'user_id'      => $otherOwner->id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->patchJson('/api/owner/update-kost', [
                'kost_id'   => $kost->kost_id,
                'nama_kost' => 'Hack Kost',
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-kost/{$kost->kost_id}")
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_owner_can_delete_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Hapus',
            'jumlah_kamar' => 2,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kost berhasil dihapus.',
            ]);

        $this->assertSoftDeleted('kosts', [
            'kost_id' => $kost->kost_id,
        ]);

        $this->getJson("/api/view-kost-details/{$kost->kost_id}")
            ->assertStatus(404);
    }

    public function test_admin_can_view_all_kosts(): void
    {
        Kost::create([
            'nama_kost'    => 'Kost Admin View',
            'jumlah_kamar' => 12,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/view-all');

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_admin_can_view_single_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Admin Detail',
            'jumlah_kamar' => 7,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/view-kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kost berhasil ditampilkan.',
            ]);
    }

    public function test_admin_can_update_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Admin Update',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $payload = [
            'kost_id'           => $kost->kost_id,
            'nama_kost'         => 'Kost Verified',
            'jumlah_kamar'      => 5,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'terverifikasi',
            'catatan_admin'     => 'Data valid',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/admin/update-kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Berhasil mengubah kost.',
            ]);

        $this->assertDatabaseHas('kosts', [
            'kost_id'           => $kost->kost_id,
            'status_verifikasi' => 'terverifikasi',
            'catatan_admin'     => 'Data valid',
        ]);
    }

    public function test_admin_can_delete_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Admin Delete',
            'jumlah_kamar' => 3,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson("/api/admin/delete-kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kost berhasil dihapus.',
            ]);

        $this->assertSoftDeleted('kosts', [
            'kost_id' => $kost->kost_id,
        ]);
    }

    public function test_penghuni_can_view_all_and_single_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Penghuni View',
            'jumlah_kamar' => 6,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/view-all')
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/view-kost/{$kost->kost_id}")
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data kost berhasil ditampilkan.',
            ]);
    }

    public function test_owner_can_manage_informasi_and_fasilitas(): void
    {
        $infoRes = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-information', ['informasi' => 'Parkir luas aman 24 jam']);

        $infoRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.informasi', 'Parkir luas aman 24 jam');

        $infoId = $infoRes->json('data.id');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-information/{$infoId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $infoId);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/view-information-all')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data', 'meta']);

        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update-information/{$infoId}", ['informasi' => 'Parkir luas CCTV'])
            ->assertStatus(200)
            ->assertJsonPath('data.informasi', 'Parkir luas CCTV');

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-information/{$infoId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('informasi', ['informasi_id' => $infoId]);

        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-facility', ['nama_fasilitas' => 'Wi-Fi 100 Mbps'])
            ->assertStatus(201)
            ->assertJsonPath('data.nama_fasilitas', 'Wi-Fi 100 Mbps');
    }

    public function test_tenant_can_manage_own_ulasan_and_cannot_modify_other_user_ulasan(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Review',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $createRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/reviews', [
                'nama_kost' => 'Kost Review',
                'rating'    => 5,
                'komentar'  => 'Sangat nyaman',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.rating', 5);

        $ulasanId = $createRes->json('data.ulasan_id');

        $otherTenant = User::factory()->create();
        $otherTenant->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($otherTenant, 'sanctum')
            ->patchJson("/api/tenant/update-reviews/{$ulasanId}", [
                'nama_kost' => 'Kost Review',
                'rating'    => 1,
                'komentar'  => 'Spam',
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->patchJson("/api/tenant/update-reviews/{$ulasanId}", [
                'nama_kost' => 'Kost Review',
                'rating'    => 4,
                'komentar'  => 'Cukup nyaman',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.rating', 4);

        $this->getJson('/api/view-all-reviews')
            ->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data', 'meta']);

        $this->actingAs($this->penghuni, 'sanctum')
            ->deleteJson("/api/tenant/delete-reviews/{$ulasanId}")
            ->assertStatus(200);
    }

    public function test_tenant_cannot_edit_or_delete_review_after_five_minutes(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Review Kedaluwarsa',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $createRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/reviews', [
                'nama_kost' => 'Kost Review Kedaluwarsa',
                'rating'    => 5,
                'komentar'  => 'Sangat nyaman',
            ])
            ->assertStatus(201);

        $ulasanId = $createRes->json('data.ulasan_id');

        $this->travel(6)->minutes();

        $this->actingAs($this->penghuni, 'sanctum')
            ->patchJson("/api/tenant/update-reviews/{$ulasanId}", [
                'nama_kost' => 'Kost Review Kedaluwarsa',
                'rating'    => 1,
                'komentar'  => 'Terlambat mengubah',
            ])
            ->assertStatus(422);

        $this->actingAs($this->penghuni, 'sanctum')
            ->deleteJson("/api/tenant/delete-reviews/{$ulasanId}")
            ->assertStatus(422);
    }

    public function test_tenant_cannot_access_owner_or_admin_routes(): void
    {
        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/owner/add-category', ['nama_kategori' => 'VIP'])
            ->assertStatus(403);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/admin/view-all')
            ->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/tenant/view-all')->assertStatus(401)->assertJson(['success' => false]);
        $this->getJson('/api/owner/view-all')->assertStatus(401)->assertJson(['success' => false]);
        $this->getJson('/api/admin/view-all')->assertStatus(401)->assertJson(['success' => false]);
    }

    public function test_admin_rejecting_kost_creates_revisi_pengajuan_notification_for_owner(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Bintang Timur',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
            'status_verifikasi' => 'pending',
        ]);

        $payload = [
            'kost_id'           => $kost->kost_id,
            'nama_kost'         => 'Kost Bintang Timur',
            'jumlah_kamar'      => 10,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Foto bangunan tampak depan dan kamar tidak jelas. Silakan ajukan ulang dengan foto yang valid.',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/admin/update-kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Berhasil mengubah kost.',
            ]);

        $this->assertDatabaseHas('kosts', [
            'kost_id'           => $kost->kost_id,
            'status_verifikasi' => 'ditolak',
            'catatan_admin'     => 'Foto bangunan tampak depan dan kamar tidak jelas. Silakan ajukan ulang dengan foto yang valid.',
        ]);

        // Pastikan notifikasi revisi pengajuan terkirim ke owner
        $this->assertDatabaseHas('notifikasi', [
            'user_id'         => $this->owner->id,
            'kategori'        => 'properti',
            'tipe_badge'      => 'revisi_pengajuan',
            'label_badge'     => 'PERLU REVISI',
            'warna_badge'     => 'warning',
            'referensi_tipe'  => 'kost',
            'referensi_id'    => $kost->kost_id,
        ]);

        // Owner dapat melihat notifikasi revisi di pusat notifikasi owner
        $ownerNotifResponse = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/notifications');

        $ownerNotifResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $notifData = collect($ownerNotifResponse->json('data'))
            ->firstWhere('referensi.id', $kost->kost_id);

        $this->assertNotNull($notifData);
        $this->assertEquals('PERLU REVISI', $notifData['badge']['label']);
        $this->assertEquals('warning', $notifData['badge']['warna']);
        $this->assertStringContainsString('memerlukan revisi', $notifData['pesan']);
        $this->assertStringContainsString('Foto bangunan tampak depan', $notifData['pesan']);
        $this->assertEquals('Revisi Pengajuan', $notifData['actions'][0]['label']);

        // Admin juga dapat memantau notifikasi ini di pusat notifikasi admin
        $adminNotifResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/notifications');

        $adminNotifResponse->assertStatus(200);
        $adminNotifData = collect($adminNotifResponse->json('data'))
            ->firstWhere('referensi.id', $kost->kost_id);
        $this->assertNotNull($adminNotifData);
        $this->assertEquals('PERLU REVISI', $adminNotifData['badge']['label']);
    }

    public function test_admin_approving_kost_creates_disetujui_notification_for_owner(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Mawar Indah',
            'jumlah_kamar' => 8,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
            'status_verifikasi' => 'pending',
        ]);

        $payload = [
            'kost_id'           => $kost->kost_id,
            'nama_kost'         => 'Kost Mawar Indah',
            'jumlah_kamar'      => 8,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'terverifikasi',
            'catatan_admin'     => 'Data valid dan lengkap.',
        ];

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/admin/update-kost', $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('notifikasi', [
            'user_id'         => $this->owner->id,
            'kategori'        => 'properti',
            'tipe_badge'      => 'listing_status',
            'label_badge'     => 'TERVERIFIKASI',
            'warna_badge'     => 'success',
            'referensi_tipe'  => 'kost',
            'referensi_id'    => $kost->kost_id,
        ]);
    }

    public function test_owner_cannot_set_verification_status_on_own_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'         => 'Kost Owner Self Verify',
            'jumlah_kamar'      => 1,
            'status_kamar'      => 'tersedia',
            'user_id'           => $this->owner->id,
            'status_verifikasi' => 'pending',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update-kost/{$kost->kost_id}", [
                'status_verifikasi' => 'terverifikasi',
                'catatan_admin'     => 'Approved sendiri',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('kosts', [
            'kost_id'           => $kost->kost_id,
            'status_verifikasi' => 'pending',
        ]);
        $this->assertDatabaseMissing('kosts', [
            'kost_id'           => $kost->kost_id,
            'status_verifikasi' => 'terverifikasi',
        ]);
    }

    public function test_admin_verification_rejects_invalid_status(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Status Invalid',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/verification-kost/{$kost->kost_id}", [
                'status' => 'invalid-status',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        $this->assertDatabaseMissing('kosts', [
            'kost_id'           => $kost->kost_id,
            'status_verifikasi' => 'invalid-status',
        ]);
    }

    public function test_admin_can_list_kost_categories(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Kost Putra']);
        Kost::create([
            'nama_kost'    => 'Kost Kategori Admin',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
            'kategori_id'  => $kategori->kategori_id,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/view-kost/categories')
            ->assertStatus(200);
    }

    public function test_owner_update_kost_without_id_returns_validation_error(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->patchJson('/api/owner/update-kost', [
                'nama_kost' => 'Tanpa ID',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('kost_id');
    }

    public function test_deleting_kategori_does_not_delete_kosts(): void
    {
        $kategori = Kategori::create(['nama_kategori' => 'Kategori Aman']);
        $kost = Kost::create([
            'nama_kost'    => 'Kost Tetap Ada',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
            'kategori_id'  => $kategori->kategori_id,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-category/{$kategori->kategori_id}")
            ->assertStatus(200);

        $this->assertDatabaseHas('kosts', [
            'kost_id'     => $kost->kost_id,
            'kategori_id' => null,
        ]);
    }

    public function test_owner_cannot_delete_kost_with_financial_history(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Punya Tagihan',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        TagihanSewa::create([
            'nomor_tagihan'        => 'TAG-QA-DELETE-1',
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kost->kost_id,
            'kamar_nomor'          => '101',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1000000,
            'total_tagihan'        => 1000000,
            'status'               => 'menunggu_pembayaran',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/delete-kost/{$kost->kost_id}")
            ->assertStatus(422);

        $this->assertDatabaseHas('kosts', ['kost_id' => $kost->kost_id]);
        $this->assertDatabaseHas('tagihan_sewa', ['kost_id' => $kost->kost_id]);
    }
}
