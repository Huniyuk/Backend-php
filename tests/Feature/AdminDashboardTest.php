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

class AdminDashboardTest extends TestCase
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

        $this->admin = User::factory()->create(['created_at' => now()->subMonth()]);
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create(['created_at' => now()->subMonth()]);
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create(['created_at' => now()->subMonth()]);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);
    }

    public function test_admin_can_fetch_dashboard_summary_cards(): void
    {
        // User baru bulan ini (2 user dari 3 user bulan lalu -> +66.7% bln ini)
        $ownerBaru = User::factory()->create(['created_at' => now()]);
        $ownerBaru->assignRole(RoleName::OWNER_KOS);

        $penghuniBaru = User::factory()->create(['created_at' => now()]);
        $penghuniBaru->assignRole(RoleName::PENGHUNI_KOS);

        // Kost dengan beragam status verifikasi:
        // 2 pending (perlu review cepat), 1 revisi, 1 terverifikasi, 1 ditolak -> total pengajuan = 3
        $kostTerverifikasi = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Terverifikasi',
            'jumlah_kamar'      => 5,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'terverifikasi',
        ]);
        Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Pending 1',
            'jumlah_kamar'      => 3,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'pending',
        ]);
        Kost::create([
            'user_id'           => $ownerBaru->id,
            'nama_kost'         => 'Kost Pending 2',
            'jumlah_kamar'      => 4,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'pending',
        ]);
        Kost::create([
            'user_id'           => $ownerBaru->id,
            'nama_kost'         => 'Kost Revisi',
            'jumlah_kamar'      => 2,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'revisi',
        ]);
        Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Ditolak',
            'jumlah_kamar'      => 1,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'ditolak',
        ]);

        // Tagihan bulan berjalan: 2 lunas (total 10.000.000 -> fee 3% = 300.000), 1 belum lunas, 1 bulan lalu
        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kostTerverifikasi->kost_id,
            'kamar_nomor'          => 'A1',
            'periode_sewa_mulai'   => now()->startOfMonth()->toDateString(),
            'periode_sewa_selesai' => now()->endOfMonth()->toDateString(),
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 6000000,
            'total_tagihan'        => 6000000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now(),
        ]);

        TagihanSewa::create([
            'user_id'              => $penghuniBaru->id,
            'kost_id'              => $kostTerverifikasi->kost_id,
            'kamar_nomor'          => 'A2',
            'periode_sewa_mulai'   => now()->startOfMonth()->toDateString(),
            'periode_sewa_selesai' => now()->endOfMonth()->toDateString(),
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 4000000,
            'total_tagihan'        => 4000000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now(),
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kostTerverifikasi->kost_id,
            'kamar_nomor'          => 'A3',
            'periode_sewa_mulai'   => now()->startOfMonth()->toDateString(),
            'periode_sewa_selesai' => now()->endOfMonth()->toDateString(),
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 2500000,
            'total_tagihan'        => 2500000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kostTerverifikasi->kost_id,
            'kamar_nomor'          => 'A4',
            'periode_sewa_mulai'   => now()->subMonths(2)->toDateString(),
            'periode_sewa_selesai' => now()->subMonth()->toDateString(),
            'jatuh_tempo'          => now()->subMonth(),
            'biaya_sewa'           => 5000000,
            'total_tagihan'        => 5000000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now()->subMonth(),
        ]);

        foreach (['/api/admin/dashboard/summary', '/api/v1/admin/dashboard/summary'] as $endpoint) {
            $res = $this->actingAs($this->admin, 'sanctum')->getJson($endpoint);

            $res->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.permintaan_kemitraan.total_pengajuan', 3)
                ->assertJsonPath('data.permintaan_kemitraan.perlu_review_cepat', 2)
                ->assertJsonPath('data.permintaan_kemitraan.status_breakdown.terverifikasi', 1)
                ->assertJsonPath('data.permintaan_kemitraan.status_breakdown.ditolak', 1)
                ->assertJsonPath('data.permintaan_kemitraan.total_kost', 5)
                ->assertJsonPath('data.total_pengguna_aktif.total_akun', 5)
                ->assertJsonPath('data.total_pengguna_aktif.penyewa_aktif', 2)
                ->assertJsonPath('data.total_pengguna_aktif.pemilik_owner', 2)
                ->assertJsonPath('data.total_pengguna_aktif.total_admin', 1)
                ->assertJsonPath('data.total_pengguna_aktif.akun_baru_bulan_ini', 2)
                ->assertJsonPath('data.total_pengguna_aktif.pertumbuhan_persen_bulan_ini', 66.7)
                ->assertJsonPath('data.total_pengguna_aktif.pertumbuhan_label', '+66.7% bln ini')
                ->assertJsonPath('data.volume_transaksi.total_volume', 10000000)
                ->assertJsonPath('data.volume_transaksi.total_volume_formatted', 'Rp 10 Jt')
                ->assertJsonPath('data.volume_transaksi.fee_platform_persen', 3)
                ->assertJsonPath('data.volume_transaksi.fee_platform', 300000)
                ->assertJsonPath('data.volume_transaksi.fee_platform_formatted', 'Rp 300.000')
                ->assertJsonPath('data.volume_transaksi.total_transaksi_aman', 2)
                ->assertJsonPath('data.volume_transaksi.total_volume_keseluruhan', 15000000)
                ->assertJsonMissingPath('data.kendala_teknis');
        }
    }

    public function test_non_admin_cannot_access_admin_dashboard_summary(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/admin/dashboard/summary')
            ->assertStatus(403);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/admin/dashboard/summary')
            ->assertStatus(403);
    }

    public function test_unauthenticated_user_cannot_access_admin_dashboard_summary(): void
    {
        $this->getJson('/api/admin/dashboard/summary')
            ->assertStatus(401);
    }
}
