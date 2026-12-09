<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use App\Support\PublicStorageUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugFixRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);
    }

    public function test_missing_local_storage_avatar_and_unsplash_page_url_resolve_to_null(): void
    {
        Storage::fake('public');

        $this->owner->update(['avatar' => 'avatars/missing-file.webp']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', null);

        Storage::disk('public')->put('avatars/existing-file.webp', 'img-bytes');
        $this->owner->update(['avatar' => 'avatars/existing-file.webp']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', Storage::disk('public')->url('avatars/existing-file.webp'));

        $this->assertNull(
            PublicStorageUrl::resolve('https://unsplash.com/id/foto/sebuah-bangunan-tinggi-dengan-pohon-di-depannya-SR9YIFI-iJw')
        );
        $this->assertSame(
            'https://images.unsplash.com/photo-12345',
            PublicStorageUrl::resolve('https://images.unsplash.com/photo-12345')
        );
    }

    public function test_kost_rejects_unsplash_html_page_url_on_create(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/add-kost', [
                'nama_kost'    => 'Kos Uji URL',
                'jumlah_kamar' => 5,
                'status_kamar' => 'tersedia',
                'foto_kost'    => 'https://unsplash.com/id/foto/sebuah-bangunan-tinggi-SR9YIFI-iJw',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['foto_kost']);
    }

    public function test_detail_kost_falls_back_to_lowest_kamar_price_when_kost_harga_is_zero(): void
    {
        $kost = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Singgah Putra UGM',
            'jumlah_kamar'      => 12,
            'sisa_kamar'        => 12,
            'status_kamar'      => 'tersedia',
            'harga'             => 0,
            'status_verifikasi' => 'terverifikasi',
            'foto_kost'         => 'https://unsplash.com/id/foto/halaman-html-saja',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar Standard',
            'harga_sewa_per_bulan' => 1200000,
            'jumlah_unit'          => 6,
            'sisa_unit'            => 6,
            'status_kamar'         => 'tersedia',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar Deluxe',
            'harga_sewa_per_bulan' => 1750000,
            'jumlah_unit'          => 6,
            'sisa_unit'            => 6,
            'status_kamar'         => 'tersedia',
        ]);

        $this->getJson("/api/view-kost-details/{$kost->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.foto_kost', null)
            ->assertJsonPath('data.harga.sewa_per_bulan', 1200000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 1200000);
    }

    public function test_kost_list_and_detail_include_empty_room_and_room_type_counts(): void
    {
        $kostWithRooms = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Dengan Kamar',
            'jumlah_kamar'      => 5,
            'sisa_kamar'        => 3,
            'status_kamar'      => 'tersedia',
            'harga'             => 1500000,
            'status_verifikasi' => 'terverifikasi',
        ]);

        Kamar::create([
            'kost_id'              => $kostWithRooms->kost_id,
            'nama_kamar'           => 'Kamar Tersedia',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 3,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        Kamar::create([
            'kost_id'              => $kostWithRooms->kost_id,
            'nama_kamar'           => 'Kamar Penuh',
            'harga_sewa_per_bulan' => 1800000,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 0,
            'status_kamar'         => 'terisi',
        ]);

        $kostWithoutRooms = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Tanpa Tipe Kamar',
            'jumlah_kamar'      => 8,
            'sisa_kamar'        => 8,
            'status_kamar'      => 'tersedia',
            'harga'             => 1000000,
            'status_verifikasi' => 'terverifikasi',
        ]);

        $this->getJson("/api/view-kost-details/{$kostWithRooms->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah_kamar', 5)
            ->assertJsonPath('data.sisa_kamar', 2)
            ->assertJsonPath('data.kamar_kosong', 2)
            ->assertJsonPath('data.kamar_terisi', 3)
            ->assertJsonPath('data.kamars_count', 2)
            ->assertJsonPath('data.has_kamars', true);

        $this->getJson("/api/view-kost-details/{$kostWithoutRooms->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah_kamar', 8)
            ->assertJsonPath('data.sisa_kamar', 8)
            ->assertJsonPath('data.kamar_kosong', 8)
            ->assertJsonPath('data.kamar_terisi', 0)
            ->assertJsonPath('data.kamars_count', 0)
            ->assertJsonPath('data.has_kamars', false);

        $listResponse = $this->getJson('/api/view-all?per_page=10')->assertStatus(200);
        $items = collect($listResponse->json('data'))->keyBy('id');

        $this->assertSame(2, $items[$kostWithRooms->kost_id]['kamar_kosong']);
        $this->assertSame(2, $items[$kostWithRooms->kost_id]['kamars_count']);
        $this->assertTrue($items[$kostWithRooms->kost_id]['has_kamars']);

        $this->assertSame(8, $items[$kostWithoutRooms->kost_id]['kamar_kosong']);
        $this->assertSame(0, $items[$kostWithoutRooms->kost_id]['kamars_count']);
        $this->assertFalse($items[$kostWithoutRooms->kost_id]['has_kamars']);
    }

    public function test_owner_rooms_returns_full_inventory_summary_across_pagination_and_filters(): void
    {
        $kost = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Inventaris Owner',
            'jumlah_kamar'      => 6,
            'sisa_kamar'        => 3,
            'status_kamar'      => 'tersedia',
            'harga'             => 1500000,
            'status_verifikasi' => 'terverifikasi',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar 101',
            'lantai'               => 'Lantai 1',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 4,
            'sisa_unit'            => 3,
            'status_kamar'         => 'tersedia',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar 201',
            'lantai'               => 'Lantai 2',
            'harga_sewa_per_bulan' => 1800000,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 0,
            'status_kamar'         => 'terisi',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar 202',
            'lantai'               => 'Lantai 2',
            'harga_sewa_per_bulan' => 1600000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 0,
            'status_kamar'         => 'maintenance',
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/rooms?per_page=1&status_kamar=tersedia')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total_kamar', 3)
            ->assertJsonPath('summary.total_unit', 7)
            ->assertJsonPath('summary.kamar_kosong', 3)
            ->assertJsonPath('summary.kamar_terisi', 4)
            ->assertJsonPath('summary.tersedia', 1)
            ->assertJsonPath('summary.terisi', 1)
            ->assertJsonPath('summary.maintenance', 1)
            ->assertJsonPath('summary.perbaikan', 1)
            ->assertJsonPath('summary.ada_tiket', 0)
            ->assertJsonPath('summary.by_lantai.Lantai 1', 1)
            ->assertJsonPath('summary.by_lantai.Lantai 2', 2);
    }

    public function test_tenant_can_rent_kost_when_rooms_are_available_despite_stale_kost_status_penuh(): void
    {
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $tenant = User::factory()->create();
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $kostWithAvailableRooms = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Stale Status Penuh',
            'jumlah_kamar'      => 2,
            'sisa_kamar'        => 0,
            'status_kamar'      => 'Penuh',
            'harga'             => 1200000,
            'status_verifikasi' => 'terverifikasi',
        ]);

        Kamar::create([
            'kost_id'              => $kostWithAvailableRooms->kost_id,
            'nama_kamar'           => 'Kamar Kosong',
            'harga_sewa_per_bulan' => 1200000,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        $this->getJson("/api/view-kost-details/{$kostWithAvailableRooms->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.status_kamar', 'Tersedia')
            ->assertJsonPath('data.kamar_kosong', 2);

        $this->actingAs($tenant, 'sanctum')
            ->postJson("/api/tenant/rent/{$kostWithAvailableRooms->kost_id}", [
                'tanggal_masuk'   => now()->addDay()->format('d/m/Y'),
                'durasi_bulan'    => 1,
                'jumlah_penghuni' => 1,
            ])
            ->assertStatus(201);

        $kostTrulyFull = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Benar Penuh',
            'jumlah_kamar'      => 1,
            'sisa_kamar'        => 1,
            'status_kamar'      => 'Tersedia',
            'harga'             => 1200000,
            'status_verifikasi' => 'terverifikasi',
        ]);

        Kamar::create([
            'kost_id'              => $kostTrulyFull->kost_id,
            'nama_kamar'           => 'Kamar Terisi',
            'harga_sewa_per_bulan' => 1200000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 0,
            'status_kamar'         => 'terisi',
        ]);

        $otherTenant = User::factory()->create();
        $otherTenant->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($otherTenant, 'sanctum')
            ->postJson("/api/tenant/rent/{$kostTrulyFull->kost_id}", [
                'tanggal_masuk'   => now()->addDay()->format('d/m/Y'),
                'durasi_bulan'    => 1,
                'jumlah_penghuni' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Maaf, kamar kost ini sudah penuh dan tidak dapat disewa.');
    }

    public function test_cors_headers_are_present_for_localhost_vite_origin_including_404_responses(): void
    {
        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        $this->withHeaders([
            'Origin'                        => 'http://localhost:5173',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/admin/view-all')
            ->assertHeader('Access-Control-Allow-Origin');

        $this->actingAs($admin, 'sanctum')
            ->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/admin/view-all')
            ->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin');

        $this->withHeaders(['Origin' => 'http://localhost:5173'])
            ->getJson('/api/view-kost-details-full/999999')
            ->assertStatus(404)
            ->assertHeader('Access-Control-Allow-Origin');
    }

    public function test_invalid_kost_id_returns_404_json_instead_of_server_error(): void
    {
        $this->getJson('/api/view-kost/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        $this->getJson('/api/view-kost-details/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);

        $this->getJson('/api/view-kost-details-full/999999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_tenant_without_active_kost_cannot_access_or_create_damage_reports(): void
    {
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);
        $tenant = User::factory()->create();
        $tenant->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($tenant, 'sanctum')
            ->getJson('/api/tenant/damage-reports')
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->actingAs($tenant, 'sanctum')
            ->postJson('/api/tenant/damage-reports', [
                'judul'     => 'Kran Bocor',
                'deskripsi' => 'Kran kamar mandi bocor sejak kemarin pagi.',
                'kategori'  => 'air',
            ])
            ->assertStatus(403)
            ->assertJsonPath('success', false);
    }
}
