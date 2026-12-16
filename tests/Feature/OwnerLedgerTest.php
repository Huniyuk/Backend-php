<?php

namespace Tests\Feature;

use App\Enums\MetodePembayaran;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Events\TagihanPembayaranSettled;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\OwnerWallet;
use App\Models\PayoutRequest;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Models\WalletMutation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class OwnerLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.platform_fee_percent' => 5,
            'services.midtrans.platform_fee_flat'    => 0,
        ]);

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->admin = User::factory()->create();
        $this->admin->assignRole(RoleName::ADMIN);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kos Melati',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Standard',
            'harga_sewa_per_bulan' => 1000000,
            'jumlah_unit'          => 10,
            'sisa_unit'            => 3,
            'status_kamar'         => 'tersedia',
        ]);
    }

    private function createPendingInvoiceAndTx(int $amount = 1000000, string $orderId = 'HNY-TEST-001'): array
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'A-01',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2026-12-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => $amount,
            'status'               => StatusTagihan::SEDANG_DIPROSES->value,
        ]);

        $tx = TransaksiPembayaran::create([
            'tagihan_id'        => $tagihan->id,
            'order_id'          => $orderId,
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nominal'           => $amount,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        return [$tagihan, $tx];
    }

    public function test_settlement_webhook_credits_owner_wallet_idempotently(): void
    {
        Event::fake([TagihanPembayaranSettled::class]);

        [$tagihan] = $this->createPendingInvoiceAndTx(1000000, 'HNY-IDEMP-001');

        $payload = [
            'order_id'           => 'HNY-IDEMP-001',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'status_code'        => '200',
            'gross_amount'       => '1000000.00',
        ];

        $this->postJson('/api/payment/midtrans/webhook', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'success');

        // Send duplicate webhook
        $this->postJson('/api/payment/midtrans/webhook', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'already_paid');

        // Delayed expire webhook must NOT revert paid tagihan
        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => 'HNY-IDEMP-001',
            'transaction_status' => 'expire',
            'status_code'        => '202',
            'gross_amount'       => '1000000.00',
        ])->assertStatus(200)->assertJsonPath('data.status', 'already_paid');

        Event::assertDispatchedTimes(TagihanPembayaranSettled::class, 1);

        $tagihan->refresh();
        $this->assertEquals(StatusTagihan::LUNAS->value, $tagihan->status);
        $this->assertEquals(50000, $tagihan->platform_fee);
        $this->assertEquals(950000, $tagihan->owner_net_amount);

        $wallet = OwnerWallet::where('owner_id', $this->owner->id)->firstOrFail();
        $this->assertEquals(950000, $wallet->balance);
        $this->assertEquals(1, WalletMutation::where('wallet_id', $wallet->id)->count());
    }

    public function test_owner_wallet_payout_and_admin_complete_flow(): void
    {
        [$tagihan] = $this->createPendingInvoiceAndTx(2000000, 'HNY-PAYOUT-001');

        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => 'HNY-PAYOUT-001',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
        ])->assertStatus(200);

        // Owner sees wallet balance = 1,900,000
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/wallet')
            ->assertStatus(200)
            ->assertJsonPath('data.balance', 1900000);

        // Owner requests payout of 1,000,000
        $payoutResp = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/payouts', [
                'amount'              => 1000000,
                'bank_name'           => 'BCA',
                'bank_account_number' => '1234567890',
                'bank_account_holder' => 'Pak Joko',
            ])
            ->assertStatus(201);

        $payoutId = $payoutResp->json('data.id');

        // Balance held immediately: 900,000 left
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/wallet')
            ->assertStatus(200)
            ->assertJsonPath('data.balance', 900000)
            ->assertJsonPath('data.pending_payout', 1000000);

        // Double-withdraw exceeding remaining balance rejected
        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/payouts', ['amount' => 1000000])
            ->assertStatus(422);

        // Admin completes payout
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/payouts/{$payoutId}/complete", [
                'proof_url'  => 'https://example.com/proof.jpg',
                'admin_note' => 'Transfer sukses',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');

        // Debit mutation recorded
        $this->assertDatabaseHas('wallet_mutations', [
            'type'       => 'debit',
            'category'   => 'penarikan_saldo',
            'net_amount' => 1000000,
        ]);

        // Admin revenue summary matches
        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/revenue')
            ->assertStatus(200)
            ->assertJsonPath('data.total_gmv', 2000000)
            ->assertJsonPath('data.total_platform_fee', 100000)
            ->assertJsonPath('data.total_owner_net', 1900000)
            ->assertJsonPath('data.total_wallet_balance', 900000)
            ->assertJsonPath('data.total_completed_payout', 1000000);
    }

    public function test_admin_reject_payout_refunds_owner_balance(): void
    {
        $wallet = OwnerWallet::create([
            'owner_id'            => $this->owner->id,
            'balance'             => 500000,
            'bank_name'           => 'BRI',
            'bank_account_number' => '99887766',
            'bank_account_holder' => 'Pak Joko',
        ]);

        $payoutId = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/payouts', ['amount' => 300000])
            ->assertStatus(201)
            ->json('data.id');

        $this->assertEquals(200000, $wallet->fresh()->balance);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/payouts/{$payoutId}/reject", [
                'admin_note' => 'Nomor rekening salah',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'rejected');

        $this->assertEquals(500000, $wallet->fresh()->balance);
        $this->assertEquals('rejected', PayoutRequest::findOrFail($payoutId)->status);
    }

    public function test_owner_stats_yearly_and_monthly_fill_zero_buckets(): void
    {
        $this->createPendingInvoiceAndTx(1000000, 'HNY-STAT-001');
        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => 'HNY-STAT-001',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
        ])->assertStatus(200);

        $year = (int) now('Asia/Jakarta')->year;
        $month = (int) now('Asia/Jakarta')->month;

        $yearly = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/stats?period=yearly&tab=pendapatan&year={$year}")
            ->assertStatus(200)
            ->assertJsonPath('data.period', 'yearly')
            ->assertJsonPath('data.total', 950000);

        $this->assertCount(12, $yearly->json('data.series'));

        $monthly = $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/stats?period=monthly&tab=transaksi&year={$year}&month={$month}")
            ->assertStatus(200)
            ->assertJsonPath('data.period', 'monthly')
            ->assertJsonPath('data.total', 1);

        $this->assertCount(now('Asia/Jakarta')->daysInMonth, $monthly->json('data.series'));
    }
}
