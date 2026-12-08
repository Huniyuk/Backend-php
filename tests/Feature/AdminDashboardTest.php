<?php

namespace Tests\Feature;

use App\Enums\MetodePembayaran;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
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

        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);
    }

    public function test_admin_can_view_dashboard_summary(): void
    {
        $kost = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kos Pondok Indah Asri',
            'jumlah_kamar'      => 15,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'pending',
        ]);

        Kamar::create([
            'kost_id'              => $kost->kost_id,
            'nama_kamar'           => 'Kamar 101',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 15,
            'sisa_unit'            => 5,
            'status_kamar'         => 'tersedia',
        ]);

        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kost->kost_id,
            'kamar_nomor'          => '101',
            'periode_sewa_mulai'   => '2026-11-01',
            'periode_sewa_selesai' => '2026-11-30',
            'jatuh_tempo'          => now(),
            'biaya_sewa'           => 1500000,
            'total_tagihan'        => 1500000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now(),
            'nomor_invoice'        => '#INV/KP-202611/0001',
        ]);

        TransaksiPembayaran::create([
            'tagihan_id'        => $tagihan->id,
            'order_id'          => 'HNY-ADM-001',
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nominal'           => 1500000,
            'status_transaksi'  => StatusTransaksi::SETTLEMENT->value,
            'waktu_pembayaran'  => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/dashboard/summary');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Ringkasan dashboard admin berhasil dimuat.',
                'data'    => [
                    'ringkasan_transaksi' => [
                        'total_transaksi_lunas' => 1,
                        'total_nominal_lunas'   => 1500000,
                        'rata_rata_transaksi'   => 1500000,
                        'menunggu_pembayaran'   => 0,
                    ],
                    'ringkasan_properti' => [
                        'total_kost'      => 1,
                        'menunggu_kurasi' => 1,
                        'total_kamar'     => 15,
                        'kamar_tersedia'  => 5,
                    ],
                ],
            ])
            ->assertJsonCount(1, 'data.transaksi_terbaru');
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

    public function test_admin_dashboard_counts_disetujui_as_terverifikasi_and_pending_amounts(): void
    {
        $kostApproved = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kos Disetujui',
            'jumlah_kamar'      => 5,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'disetujui',
        ]);

        Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kos Revisi',
            'jumlah_kamar'      => 3,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'perlu_revisi',
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $kostApproved->kost_id,
            'kamar_nomor'          => '101',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(3),
            'biaya_sewa'           => 3400000,
            'total_tagihan'        => 3400000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/dashboard/summary');

        $response->assertStatus(200)
            ->assertJsonPath('data.ringkasan_properti.total_kost', 2)
            ->assertJsonPath('data.ringkasan_properti.terverifikasi', 1)
            ->assertJsonPath('data.ringkasan_properti.perlu_revisi', 1)
            ->assertJsonPath('data.ringkasan_transaksi.total_transaksi', 1)
            ->assertJsonPath('data.ringkasan_transaksi.menunggu_pembayaran', 1)
            ->assertJsonPath('data.ringkasan_transaksi.total_nominal_menunggu', 3400000);
    }
}
