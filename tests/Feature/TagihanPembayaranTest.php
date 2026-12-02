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

class TagihanPembayaranTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::ADMIN->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create([
            'phone_number' => '081244920204',
        ]);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kos Pondok Indah Asri',
            'jumlah_kamar' => 15,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Pondok Indah No. 12',
            'user_id'      => $this->owner->id,
        ]);
    }

    public function test_penghuni_can_get_tagihan_aktif_with_breakdown_and_kost_details(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'                   => $this->penghuni->id,
            'kost_id'                   => $this->kost->kost_id,
            'kamar_nomor'               => 'Kamar Deluxe 204',
            'periode_sewa_mulai'        => '2024-05-01',
            'periode_sewa_selesai'      => '2024-05-31',
            'jatuh_tempo'               => now()->addDays(7),
            'biaya_sewa'                => 1650000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 50000,
            'diskon'                    => 50000,
            'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/invoices/active');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Tagihan sewa aktif berhasil dimuat.',
                'data'    => [
                    'id'            => $tagihan->id,
                    'kamar_nomor'   => 'Kamar Deluxe 204',
                    'kost'          => [
                        'kost_id'   => $this->kost->kost_id,
                        'nama_kost' => 'Kos Pondok Indah Asri',
                    ],
                    'rincian_biaya' => [
                        'biaya_sewa'                => 1650000,
                        'biaya_listrik_air'         => 150000,
                        'biaya_kebersihan_keamanan' => 50000,
                        'diskon'                    => 50000,
                        'total_tagihan'             => 1800000,
                    ],
                    'status'        => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                ],
            ]);

        $this->assertEquals(1800000, $response->json('data.rincian_biaya.total_tagihan'));
    }

    public function test_penghuni_receives_null_when_no_active_bill(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/invoices/active');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Tidak ada tagihan sewa aktif yang perlu dibayar.',
                'data'    => null,
            ]);
    }

    public function test_penghuni_can_checkout_payment_with_bca_va(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/invoices/{$tagihan->id}/checkout", [
                'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Instruksi pembayaran berhasil dibuat.',
                'data'    => [
                    'transaksi' => [
                        'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
                        'bank'              => 'bca',
                        'nominal'           => 1800000,
                        'status_transaksi'  => StatusTransaksi::PENDING->value,
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.transaksi.nomor_va'));
        $this->assertStringStartsWith('8277', $response->json('data.transaksi.nomor_va'));

        $this->assertDatabaseHas('transaksi_pembayaran', [
            'tagihan_id'        => $tagihan->id,
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        $this->assertDatabaseHas('tagihan_sewa', [
            'id'     => $tagihan->id,
            'status' => StatusTagihan::SEDANG_DIPROSES->value,
        ]);
    }

    public function test_penghuni_can_checkout_payment_with_qris(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/invoices/{$tagihan->id}/checkout", [
                'metode_pembayaran' => MetodePembayaran::QRIS->value,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'transaksi' => [
                        'metode_pembayaran' => MetodePembayaran::QRIS->value,
                        'tipe_pembayaran'   => 'qris',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.transaksi.qr_code_url'));
    }

    public function test_penghuni_cannot_checkout_already_paid_bill(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::LUNAS->value,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/invoices/{$tagihan->id}/checkout", [
                'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_penghuni_cannot_checkout_other_tenant_bill(): void
    {
        $otherTenant = User::factory()->create();
        $otherTenant->assignRole(RoleName::PENGHUNI_KOS);

        $tagihan = TagihanSewa::create([
            'user_id'              => $otherTenant->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 205',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/invoices/{$tagihan->id}/checkout", [
                'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_penghuni_can_toggle_auto_debit(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'auto_debit'           => false,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->patchJson("/api/tenant/invoices/{$tagihan->id}/auto-debit", [
                'auto_debit' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'auto_debit' => true,
                ],
            ]);

        $this->assertDatabaseHas('tagihan_sewa', [
            'id'         => $tagihan->id,
            'auto_debit' => true,
        ]);
    }

    public function test_penghuni_can_get_riwayat_pembayaran_with_statistics_and_invoice_format(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $tagihan = TagihanSewa::create([
                'user_id'              => $this->penghuni->id,
                'kost_id'              => $this->kost->kost_id,
                'kamar_nomor'          => 'Kamar Deluxe 204',
                'periode_sewa_mulai'   => "2024-0{$i}-01",
                'periode_sewa_selesai' => "2024-0{$i}-28",
                'jatuh_tempo'          => "2024-0{$i}-25",
                'biaya_sewa'           => 1850000,
                'status'               => StatusTagihan::LUNAS->value,
                'nomor_invoice'        => "#INV/KP-20240{$i}/0014",
                'tanggal_bayar'        => "2024-0{$i}-25 14:20:00",
            ]);

            TransaksiPembayaran::create([
                'tagihan_id'        => $tagihan->id,
                'order_id'          => "ORDER-00{$i}",
                'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
                'tipe_pembayaran'   => 'bank_transfer',
                'nominal'           => 1850000,
                'status_transaksi'  => StatusTransaksi::SETTLEMENT->value,
                'waktu_pembayaran'  => "2024-0{$i}-25 14:20:00",
            ]);
        }

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/invoices/history');

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'message'   => 'Daftar riwayat transaksi & kuitansi berhasil dimuat.',
                'statistik' => [
                    'total_akumulasi'   => 5550000,
                    'total_kuitansi'    => 3,
                    'rata_rata_bulanan' => 1850000,
                ],
            ]);

        $this->assertCount(3, $response->json('data'));
        $this->assertStringStartsWith('#INV/KP-', $response->json('data.0.nomor_invoice'));
    }

    public function test_penghuni_can_filter_riwayat_by_year_and_search_by_invoice(): void
    {
        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 204',
            'periode_sewa_mulai'   => '2023-04-01',
            'periode_sewa_selesai' => '2023-04-30',
            'jatuh_tempo'          => '2023-04-25',
            'biaya_sewa'           => 1850000,
            'status'               => StatusTagihan::LUNAS->value,
            'nomor_invoice'        => '#INV/KP-202304/0014',
            'tanggal_bayar'        => '2023-04-25 10:00:00',
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 204',
            'periode_sewa_mulai'   => '2024-04-01',
            'periode_sewa_selesai' => '2024-04-30',
            'jatuh_tempo'          => '2024-04-25',
            'biaya_sewa'           => 1850000,
            'status'               => StatusTagihan::LUNAS->value,
            'nomor_invoice'        => '#INV/KP-202404/0014',
            'tanggal_bayar'        => '2024-04-25 10:00:00',
        ]);

        $yearResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/invoices/history?tahun=2024');

        $yearResponse->assertStatus(200);
        $this->assertCount(1, $yearResponse->json('data'));
        $this->assertEquals('#INV/KP-202404/0014', $yearResponse->json('data.0.nomor_invoice'));

        $searchResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/invoices/history?search=202304');

        $searchResponse->assertStatus(200);
        $this->assertCount(1, $searchResponse->json('data'));
        $this->assertEquals('#INV/KP-202304/0014', $searchResponse->json('data.0.nomor_invoice'));
    }

    public function test_midtrans_webhook_settlement_updates_bill_to_lunas_and_generates_invoice_number(): void
    {
        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar Deluxe 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::SEDANG_DIPROSES->value,
        ]);

        $orderId = 'HNY-TAG-TEST-1234';

        $transaksi = TransaksiPembayaran::create([
            'tagihan_id'        => $tagihan->id,
            'order_id'          => $orderId,
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nominal'           => 1800000,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        $payload = [
            'order_id'           => $orderId,
            'status_code'        => '200',
            'gross_amount'       => '1800000.00',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
        ];

        $response = $this->postJson('/api/payment/midtrans/webhook', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Pembayaran berhasil dikonfirmasi dan status diubah menjadi LUNAS.',
            ]);

        $this->assertDatabaseHas('tagihan_sewa', [
            'id'     => $tagihan->id,
            'status' => StatusTagihan::LUNAS->value,
        ]);

        $freshTagihan = $tagihan->fresh();
        $this->assertNotEmpty($freshTagihan->nomor_invoice);
        $this->assertStringStartsWith('#INV/KP-', $freshTagihan->nomor_invoice);

        $this->assertDatabaseHas('transaksi_pembayaran', [
            'id'               => $transaksi->id,
            'status_transaksi' => StatusTransaksi::SETTLEMENT->value,
        ]);
    }

    public function test_owner_can_create_tagihan_for_tenant(): void
    {
        $payload = [
            'user_id'                   => $this->penghuni->id,
            'kost_id'                   => $this->kost->kost_id,
            'kamar_nomor'               => 'Kamar Deluxe 204',
            'periode_sewa_mulai'        => '2024-06-01',
            'periode_sewa_selesai'      => '2024-06-30',
            'jatuh_tempo'               => '2024-05-30 23:59:59',
            'biaya_sewa'                => 1650000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 50000,
            'diskon'                    => 50000,
            'catatan'                   => 'Tagihan sewa bulan Juni 2024.',
        ];

        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/invoices', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Tagihan sewa kamar baru berhasil diterbitkan.',
                'data'    => [
                    'kamar_nomor'   => 'Kamar Deluxe 204',
                    'rincian_biaya' => [
                        'total_tagihan' => 1800000,
                    ],
                    'status'        => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                ],
            ]);

        $this->assertDatabaseHas('tagihan_sewa', [
            'user_id'       => $this->penghuni->id,
            'kost_id'       => $this->kost->kost_id,
            'total_tagihan' => 1800000,
        ]);
    }

    public function test_owner_cannot_create_tagihan_for_other_owner_kost(): void
    {
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole(RoleName::OWNER_KOS);

        $otherKost = Kost::create([
            'nama_kost'    => 'Kost Milik Orang Lain',
            'jumlah_kamar' => 5,
            'status_kamar' => 'tersedia',
            'user_id'      => $otherOwner->id,
        ]);

        $payload = [
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $otherKost->kost_id,
            'kamar_nomor'          => 'Kamar 101',
            'periode_sewa_mulai'   => '2024-06-01',
            'periode_sewa_selesai' => '2024-06-30',
            'jatuh_tempo'          => '2024-05-30 23:59:59',
            'biaya_sewa'           => 1000000,
        ];

        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/invoices', $payload)
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }

    public function test_midtrans_webhook_verifies_signature_key_when_server_key_configured(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-secret-test']);

        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::SEDANG_DIPROSES->value,
        ]);

        $orderId = 'HNY-SIG-TEST-001';

        TransaksiPembayaran::create([
            'tagihan_id'        => $tagihan->id,
            'order_id'          => $orderId,
            'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            'tipe_pembayaran'   => 'bank_transfer',
            'nominal'           => 1800000,
            'status_transaksi'  => StatusTransaksi::PENDING->value,
        ]);

        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => $orderId,
            'status_code'        => '200',
            'gross_amount'       => '1800000.00',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'signature_key'      => 'invalid-signature',
        ])->assertStatus(403)
            ->assertJson(['success' => false]);

        $validSignature = hash('sha512', $orderId . '200' . '1800000.00' . 'SB-Mid-server-secret-test');

        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => $orderId,
            'status_code'        => '200',
            'gross_amount'       => '1800000.00',
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
            'signature_key'      => $validSignature,
        ])->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_checkout_reports_invalid_midtrans_credentials_explicitly(): void
    {
        config([
            'services.midtrans.server_key'            => 'SB-Mid-server-invalid',
            'services.midtrans.is_production'         => false,
            'services.midtrans.force_http_in_testing' => true,
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => \Illuminate\Support\Facades\Http::response([
                'status_code'    => '401',
                'status_message' => 'Access denied due to unauthorized transaction, please check client or server key',
            ], 401),
        ]);

        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 204',
            'periode_sewa_mulai'   => '2024-05-01',
            'periode_sewa_selesai' => '2024-05-31',
            'jatuh_tempo'          => now()->addDays(7),
            'biaya_sewa'           => 1800000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/invoices/{$tagihan->id}/checkout", [
                'metode_pembayaran' => MetodePembayaran::BCA_VA->value,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }
}
