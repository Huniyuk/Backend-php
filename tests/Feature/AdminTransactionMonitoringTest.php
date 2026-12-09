<?php

namespace Tests\Feature;

use App\Enums\MetodePembayaran;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Models\Kost;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTransactionMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create(['name' => 'Owner Monitoring']);
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create(['name' => 'Satriya Kumara']);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kos Griya Asri',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
        ]);
    }

    public function test_admin_can_list_filter_and_view_transaction_monitoring(): void
    {
        $tagihanLunas = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => '204',
            'periode_sewa_mulai'   => '2026-11-01',
            'periode_sewa_selesai' => '2026-11-30',
            'jatuh_tempo'          => now(),
            'biaya_sewa'           => 1850000,
            'total_tagihan'        => 1850000,
            'status'               => StatusTagihan::LUNAS->value,
            'nomor_invoice'        => '#INV/KP-202611/0099',
            'tanggal_bayar'        => now(),
        ]);

        $trxSettlement = TransaksiPembayaran::create([
            'tagihan_id'        => $tagihanLunas->id,
            'order_id'          => 'HNY-MON-001',
            'metode_pembayaran' => MetodePembayaran::QRIS->value,
            'tipe_pembayaran'   => 'qris',
            'nominal'           => 1850000,
            'status_transaksi'  => StatusTransaksi::SETTLEMENT->value,
            'waktu_pembayaran'  => now(),
        ]);

        $tagihanPending = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => '205',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 1500000,
            'total_tagihan'        => 1500000,
            'status'               => StatusTagihan::SEDANG_DIPROSES->value,
        ]);

        TransaksiPembayaran::create([
            'tagihan_id'        => $tagihanPending->id,
            'order_id'          => 'HNY-MON-002',
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nomor_va'          => '827712345678',
            'bank'              => 'bca',
            'nominal'           => 1500000,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        $listRes = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/transactions');

        $listRes->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJson([
                'success' => true,
                'summary' => [
                    'total_transaksi'          => 2,
                    'settlement_count'         => 1,
                    'total_nominal_settlement' => 1850000,
                    'pending_count'            => 1,
                    'total_nominal_pending'    => 1500000,
                ],
            ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/transactions?status=settlement&metode_pembayaran=qris&search=HNY-MON-001')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', 'HNY-MON-001')
            ->assertJsonPath('data.0.penghuni.name', 'Satriya Kumara')
            ->assertJsonPath('data.0.kost.nama_kost', 'Kos Griya Asri');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/transactions/summary')
            ->assertStatus(200)
            ->assertJsonPath('data.total_transaksi', 2);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/transactions/{$trxSettlement->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.order_id', 'HNY-MON-001')
            ->assertJsonPath('data.tagihan.nomor_invoice', '#INV/KP-202611/0099');
    }

    public function test_admin_transaction_search_matches_payment_method_label_and_bank(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => '206',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 3400000,
            'total_tagihan'        => 3400000,
            'status'               => StatusTagihan::SEDANG_DIPROSES->value,
        ]);

        TransaksiPembayaran::create([
            'tagihan_id'        => $tagihan->id,
            'order_id'          => 'HNY-MON-BNI-001',
            'metode_pembayaran' => MetodePembayaran::BNI_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nomor_va'          => '988123456789',
            'bank'              => 'bni',
            'nominal'           => 3400000,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/transactions?search=BNI')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', 'HNY-MON-BNI-001');

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/transactions?search=Virtual%20Account')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_id', 'HNY-MON-BNI-001');
    }

    public function test_non_admin_cannot_access_transaction_monitoring(): void
    {
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/admin/transactions')
            ->assertStatus(403);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/admin/transactions')
            ->assertStatus(403);
    }
}
