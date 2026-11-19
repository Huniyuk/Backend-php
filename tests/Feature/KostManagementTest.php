<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kategori;
use App\Models\Kost;
use App\Models\Role;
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

    public function test_owner_can_create_kategori(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/tambah_kategori', [
                'nama_kategori' => 'Kost Putra',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'tambah kategori berhasil',
            ]);

        $this->assertDatabaseHas('kategori', [
            'nama_kategori' => 'Kost Putra',
        ]);
    }

    public function test_owner_cannot_create_kategori_with_invalid_data(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/tambah_kategori', []);

        $response->assertStatus(422)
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
            ->postJson('/api/owner/tambah_kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'kost berhasil ditambahkan',
            ]);

        $this->assertDatabaseHas('kosts', [
            'nama_kost' => 'Kost Melati',
            'user_id'   => $this->owner->id,
        ]);
    }

    public function test_owner_can_view_all_kosts(): void
    {
        Kost::create([
            'nama_kost'    => 'Kost Bunga',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/lihat_semua');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'semua kost',
            ]);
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
            ->getJson("/api/owner/lihat_kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'data berhasil ditampilkan',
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
            ->patchJson('/api/owner/ubah_kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'berhasil mengubah kost',
            ]);

        $this->assertDatabaseHas('kosts', [
            'kost_id'   => $kost->kost_id,
            'nama_kost' => 'Kost Baru',
        ]);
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
            ->deleteJson("/api/owner/hapus_kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'data kost berhasil dihapus',
            ]);

        $this->assertDatabaseMissing('kosts', [
            'kost_id' => $kost->kost_id,
        ]);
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
            ->getJson('/api/admin/lihat_semua');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'semua kost',
            ]);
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
            ->getJson("/api/admin/lihat_kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'data berhasil ditampilkan',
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
            ->patchJson('/api/admin/ubah_kost', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'berhasil mengubah kost',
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
            ->deleteJson("/api/admin/hapus_kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'data kost berhasil dihapus',
            ]);

        $this->assertDatabaseMissing('kosts', [
            'kost_id' => $kost->kost_id,
        ]);
    }

    public function test_penghuni_can_view_all_kosts(): void
    {
        Kost::create([
            'nama_kost'    => 'Kost Penghuni View',
            'jumlah_kamar' => 6,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/penghuni/lihat_semua');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'semua kost',
            ]);
    }

    public function test_penghuni_can_view_single_kost(): void
    {
        $kost = Kost::create([
            'nama_kost'    => 'Kost Penghuni Detail',
            'jumlah_kamar' => 4,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_kost/{$kost->kost_id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'data berhasil ditampilkan',
            ]);
    }

    public function test_tenant_cannot_access_owner_or_admin_routes(): void
    {
        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/owner/tambah_kategori', ['nama_kategori' => 'VIP'])
            ->assertStatus(403);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/admin/lihat_semua')
            ->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_protected_routes(): void
    {
        $this->getJson('/api/penghuni/lihat_semua')->assertStatus(401);
        $this->getJson('/api/owner/lihat_semua')->assertStatus(401);
        $this->getJson('/api/admin/lihat_semua')->assertStatus(401);
    }
}
