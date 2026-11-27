<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $penghuni;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);
    }

    public function test_owner_can_view_dashboard_summary_cards(): void
    {
        $kost1 = Kost::create([
            'nama_kost'    => 'Kos Griya Asri 1',
            'jumlah_kamar' => 24,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $kost2 = Kost::create([
            'nama_kost'    => 'Kos Griya Asri 2',
            'jumlah_kamar' => 24,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        Kamar::create([
            'kost_id'              => $kost1->kost_id,
            'nama_kamar'           => 'Kamar Lantai 1',
            'lantai'               => '1',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 24,
            'sisa_unit'            => 4,
            'status_kamar'         => 'tersedia',
        ]);

        Kamar::create([
            'kost_id'              => $kost2->kost_id,
            'nama_kamar'           => 'Kamar Lantai 2',
            'lantai'               => '2',
            'harga_sewa_per_bulan' => 1750000,
            'jumlah_unit'          => 12,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        Kamar::create([
            'kost_id'              => $kost2->kost_id,
            'nama_kamar'           => 'Kamar Lantai 3',
            'lantai'               => '3',
            'harga_sewa_per_bulan' => 1850000,
            'jumlah_unit'          => 12,
            'sisa_unit'            => 0,
            'status_kamar'         => 'terisi',
        ]);

        for ($i = 0; $i < 3; $i++) {
            $tenant = User::factory()->create();
            KostUser::create([
                'user_id'        => $tenant->id,
                'kost_id'        => $kost1->kost_id,
                'tanggal_masuk'  => now()->toDateString(),
                'durasi_bulan'   => 1,
                'tanggal_keluar' => now()->addMonth()->toDateString(),
                'total_harga'    => 1500000,
                'status'         => 'pending',
            ]);
        }

        $response = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/dashboard');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'kapasitas_properti' => [
                        'total_kamar'   => 48,
                        'jumlah_gedung' => 2,
                        'jumlah_lantai' => 3,
                        'filter_gedung' => 'Semua Gedung',
                    ],
                    'unit_siap_huni' => [
                        'total_kosong'         => 6,
                        'persentase_siap_sewa' => 12.5,
                    ],
                    'tingkat_keterisian' => [
                        'total_terisi'        => 42,
                        'persentase_okupansi' => 87.5,
                        'status_okupansi'     => 'Okupansi Tinggi',
                        'target_tercapai'     => true,
                    ],
                    'reservasi_online' => [
                        'pengajuan_baru'      => 3,
                        'perlu_respon_segera' => true,
                    ],
                ],
            ]);
    }
}
