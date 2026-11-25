<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleRouteProtectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);
    }

    public function test_guest_cannot_access_owner_routes(): void
    {
        $this->postJson('/api/owner/add-kost')
            ->assertStatus(401)
            ->assertJson(['success' => false]);
    }

    public function test_owner_can_access_owner_routes(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole(RoleName::OWNER_KOS);

        $response = $this->actingAs($owner, 'sanctum')->postJson('/api/owner/add-kost', [
            'nama_kost'    => 'Kost Mawar',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    public function test_tenant_cannot_access_owner_routes(): void
    {
        $tenant = User::factory()->create();
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($tenant, 'sanctum')
            ->postJson('/api/owner/add-kost', [
                'nama_kost'    => 'Kost Ilegal',
                'jumlah_kamar' => 5,
                'status_kamar' => 'tersedia',
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }
}
