<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create([
            'email' => 'superadmin@huniyuk.com',
        ]);
        $this->admin->assignRole(RoleName::ADMIN);
    }

    public function test_guest_cannot_access_admin_user_management(): void
    {
        $this->getJson('/api/admin/users')->assertStatus(401);
        $this->postJson('/api/admin/users', [])->assertStatus(401);
    }

    public function test_non_admin_cannot_access_admin_user_management(): void
    {
        $tenant = User::factory()->create();
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($tenant, 'sanctum')
            ->getJson('/api/admin/users')
            ->assertStatus(403);
    }

    public function test_admin_can_list_users_with_search_and_role_filter(): void
    {
        $owner = User::factory()->create(['name' => 'Budi Owner', 'email' => 'budi@owner.com']);
        $owner->assignRole(RoleName::OWNER_KOS);

        $tenant = User::factory()->create(['name' => 'Siti Tenant', 'email' => 'siti@tenant.com']);
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        // 1. List all users
        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/admin/users');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'counters' => [
                    'penyewa_aktif',
                    'pemilik_owner',
                    'total_admin',
                    'total_akun',
                ],
                'data',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonPath('counters.penyewa_aktif', 1)
            ->assertJsonPath('counters.pemilik_owner', 1)
            ->assertJsonPath('counters.total_admin', 1)
            ->assertJsonPath('counters.total_akun', 3);
        $this->assertCount(3, $response->json('data')); // admin + owner + tenant

        // 2. Filter by role
        $filterResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?role=' . RoleName::OWNER_KOS->value);
        $filterResponse->assertStatus(200);
        $this->assertCount(1, $filterResponse->json('data'));
        $this->assertEquals('Budi Owner', $filterResponse->json('data.0.name'));

        // 3. Search by name
        $searchResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?search=Siti');
        $searchResponse->assertStatus(200);
        $this->assertCount(1, $searchResponse->json('data'));
        $this->assertEquals('Siti Tenant', $searchResponse->json('data.0.name'));

        // 4. Search by email
        $searchEmailRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?email=budi@owner.com');
        $searchEmailRes->assertStatus(200);
        $this->assertCount(1, $searchEmailRes->json('data'));
        $this->assertEquals('Budi Owner', $searchEmailRes->json('data.0.name'));

        // 5. Search by no hp
        $tenant->update(['phone_number' => '08991234567']);
        $searchPhoneRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users?no_hp=08991234567');
        $searchPhoneRes->assertStatus(200);
        $this->assertCount(1, $searchPhoneRes->json('data'));
        $this->assertEquals('Siti Tenant', $searchPhoneRes->json('data.0.name'));

        // 6. Test dedicated stats endpoint
        $statsResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users/stats');
        $statsResponse->assertStatus(200)
            ->assertJsonPath('data.penyewa_aktif', 1)
            ->assertJsonPath('data.pemilik_owner', 1)
            ->assertJsonPath('data.total_akun', 3);
    }

    public function test_admin_can_view_single_user_detail(): void
    {
        $owner = User::factory()->create([
            'name'         => 'Pak RT Kos',
            'email'        => 'pakrt@kos.com',
            'phone_number' => '08123456789',
        ]);
        $owner->assignRole(RoleName::OWNER_KOS);
        $owner->kost()->create(['nama_kost' => 'Kost Berkah RT']);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users/' . $owner->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Detail data pengguna.',
                'data'    => [
                    'id'           => $owner->id,
                    'name'         => 'Pak RT Kos',
                    'email'        => 'pakrt@kos.com',
                    'phone_number' => '08123456789',
                    'role'         => 'owner_kos',
                    'nama_kos'     => 'Kost Berkah RT',
                ],
            ]);
    }

    public function test_admin_gets_404_when_user_not_found(): void
    {
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users/non-existent-id')
            ->assertStatus(404);
    }

    public function test_admin_can_create_new_owner_user_with_avatar_and_kost(): void
    {
        Storage::fake('public');
        $avatarFile = UploadedFile::fake()->image('owner.png', 100, 100);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->post('/api/admin/users', [
                'name'         => 'Owner Baru',
                'email'        => 'ownerbaru@huniyuk.com',
                'password'     => 'secret1234',
                'role'         => RoleName::OWNER_KOS->value,
                'phone_number' => '087711223344',
                'nama_kos'     => 'Kost Melati Indah',
                'avatar'       => $avatarFile,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Pengguna baru berhasil ditambahkan.',
                'data'    => [
                    'name'         => 'Owner Baru',
                    'email'        => 'ownerbaru@huniyuk.com',
                    'role'         => 'owner_kos',
                    'nama_kos'     => 'Kost Melati Indah',
                    'phone_number' => '087711223344',
                ],
            ]);

        $user = User::where('email', 'ownerbaru@huniyuk.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret1234', $user->password));
        $this->assertTrue($user->hasRole(RoleName::OWNER_KOS));
        $this->assertEquals('Kost Melati Indah', $user->kost->nama_kost);
        $this->assertNotNull($user->avatar);
        $this->assertStringEndsWith('.webp', $user->avatar);
        Storage::disk('public')->assertExists($user->avatar);
    }

    public function test_admin_can_update_user_role_and_password(): void
    {
        $user = User::factory()->create([
            'name'     => 'Calon Owner',
            'email'    => 'calon@huniyuk.com',
            'password' => Hash::make('oldpassword'),
        ]);
        $user->assignRole(RoleName::PENGHUNI_KOS);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/admin/users/' . $user->id, [
                'name'     => 'Menjadi Owner',
                'role'     => RoleName::OWNER_KOS->value,
                'nama_kos' => 'Kost Impian',
                'password' => 'newpassword123',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Data pengguna berhasil diperbarui.',
                'data'    => [
                    'name'     => 'Menjadi Owner',
                    'role'     => 'owner_kos',
                    'nama_kos' => 'Kost Impian',
                ],
            ]);

        $user->refresh();
        $this->assertTrue($user->hasRole(RoleName::OWNER_KOS));
        $this->assertFalse($user->hasRole(RoleName::PENGHUNI_KOS));
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertEquals('Kost Impian', $user->kost->nama_kost);
    }

    public function test_admin_can_delete_user(): void
    {
        $user = User::factory()->create();
        $user->assignRole(RoleName::PENGHUNI_KOS);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson('/api/admin/users/' . $user->id);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Pengguna berhasil dihapus.',
            ]);

        $this->assertSoftDeleted('users', ['id' => $user->id]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/users/' . $user->id)
            ->assertStatus(404);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->deleteJson('/api/admin/users/' . $this->admin->id);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_cannot_delete_owner_with_kost(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(RoleName::OWNER_KOS);

        $kost = Kost::create([
            'nama_kost'    => 'Kost Milik Owner',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $owner->id,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson('/api/admin/users/' . $owner->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
        $this->assertDatabaseHas('kosts', ['kost_id' => $kost->kost_id]);
    }

    public function test_admin_cannot_delete_tenant_with_invoice(): void
    {
        $tenant = User::factory()->create();
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $owner = User::factory()->create();
        $owner->assignRole(RoleName::OWNER_KOS);
        $kost = Kost::create([
            'nama_kost'    => 'Kost Untuk Tagihan',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
            'user_id'      => $owner->id,
        ]);

        \App\Models\TagihanSewa::create([
            'nomor_tagihan'        => 'TAG-QA-USER-DELETE-1',
            'user_id'              => $tenant->id,
            'kost_id'              => $kost->kost_id,
            'kamar_nomor'          => '101',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1000000,
            'total_tagihan'        => 1000000,
            'status'               => 'menunggu_pembayaran',
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->deleteJson('/api/admin/users/' . $tenant->id)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user']);

        $this->assertDatabaseHas('users', ['id' => $tenant->id]);
    }
}
