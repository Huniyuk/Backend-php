<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerRegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);
    }

    private function validOwnerPayload(string $email = 'owner@example.com'): array
    {
        return [
            'name'                  => 'Budi Santoso',
            'email'                 => $email,
            'phone_number'          => '082232583770',
            'alamat_domisili'       => 'Jl. Merdeka No. 1, Bandung',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'nama_kost'             => 'Kos Melati Indah',
            'alamat'                => 'Jl. Dago No. 10, Bandung',
            'jumlah_kamar'          => 12,
            'harga'                 => 1500000,
            'nama_kategori'         => 'Campur',
            'deskripsi'             => 'Dekat kampus dan akses mudah.',
            'latitude'              => -6.8915,
            'longitude'             => 107.6107,
        ];
    }

    public function test_owner_can_register_with_kost_and_map_coordinates_and_cannot_login_before_approval(): void
    {
        $res = $this->postJson('/api/auth/register-owner', $this->validOwnerPayload());

        $res->assertStatus(201)
            ->assertJsonPath('data.requires_approval', true)
            ->assertJsonPath('data.user.account_status', 'pending_approval')
            ->assertJsonPath('data.user.role', RoleName::OWNER_KOS->value)
            ->assertJsonPath('data.user.kost.nama_kost', 'Kos Melati Indah')
            ->assertJsonMissingPath('data.token');

        $this->assertDatabaseHas('users', [
            'email'          => 'owner@example.com',
            'account_status' => 'pending_approval',
        ]);

        $this->assertDatabaseHas('kosts', [
            'nama_kost'         => 'Kos Melati Indah',
            'jumlah_kamar'      => 12,
            'status_verifikasi' => 'pending',
        ]);

        // Pending owner cannot log in yet.
        $loginRes = $this->postJson('/api/auth/login', [
            'email'    => 'owner@example.com',
            'password' => 'password123',
        ]);

        $loginRes->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_admin_can_approve_owner_and_then_owner_can_login(): void
    {
        $regRes = $this->postJson('/api/auth/register-owner', $this->validOwnerPayload('approve@example.com'));
        $ownerId = $regRes->json('data.user.id');

        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN->value);
        Sanctum::actingAs($admin);

        $approveRes = $this->patchJson("/api/admin/users/{$ownerId}/approve");
        $approveRes->assertOk()
            ->assertJsonPath('data.account_status', 'active')
            ->assertJsonPath('data.kost.status_verifikasi', 'terverifikasi');

        // Now owner can log in and receive token.
        $loginRes = $this->postJson('/api/auth/login', [
            'email'    => 'approve@example.com',
            'password' => 'password123',
        ]);

        $loginRes->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'token',
                    'user' => ['id', 'email', 'account_status'],
                ],
            ]);
    }

    public function test_admin_can_reject_owner_and_owner_stays_blocked_from_login(): void
    {
        $regRes = $this->postJson('/api/auth/register-owner', $this->validOwnerPayload('reject@example.com'));
        $ownerId = $regRes->json('data.user.id');

        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN->value);
        Sanctum::actingAs($admin);

        $rejectRes = $this->patchJson("/api/admin/users/{$ownerId}/reject", [
            'reason' => 'Titik peta tidak sesuai alamat kos.',
        ]);
        $rejectRes->assertOk()
            ->assertJsonPath('data.account_status', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Titik peta tidak sesuai alamat kos.');

        $loginRes = $this->postJson('/api/auth/login', [
            'email'    => 'reject@example.com',
            'password' => 'password123',
        ]);

        $loginRes->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }
}
