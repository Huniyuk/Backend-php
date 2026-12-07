<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KamarManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $otherOwner;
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

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->otherOwner = User::factory()->create();
        $this->otherOwner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create(['phone_number' => '081234567890']);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'user_id'             => $this->owner->id,
            'nama_kost'           => 'Kost Harmoni Residence',
            'jumlah_kamar'        => 0,
            'sisa_kamar'          => 0,
            'status_kamar'        => 'Tersedia',
            'alamat'              => 'Jl. Sudirman No. 25, Jakarta',
            'harga'               => 1000000,
            'kapasitas_per_kamar' => 1,
            'status_verifikasi'   => 'terverifikasi',
        ]);
    }

    public function test_owner_can_create_multiple_kamar_in_one_kost_and_syncs_kost_summary(): void
    {
        $wifi = Fasilitas::create(['nama_fasilitas' => 'WiFi']);
        $ac = Fasilitas::create(['nama_fasilitas' => 'AC']);

        $res1 = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Kamar Standard Nyaman',
                'nomor_kamar'          => 'S-01',
                'tipe_kamar'           => 'standard',
                'lantai'               => '1',
                'ukuran_kamar'         => '3x3 m',
                'harga_sewa_per_bulan' => 1200000,
                'kapasitas_maks'       => 1,
                'jumlah_unit'          => 3,
                'sisa_unit'            => 2,
                'status_kamar'         => 'tersedia',
                'deskripsi_kamar'      => 'Kamar standar nyaman untuk 1 orang.',
                'fasilitas_ids'        => [$wifi->fasilitas_id],
            ]);

        $res1->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama_kamar', 'Kamar Standard Nyaman')
            ->assertJsonPath('data.harga.sewa_per_bulan', 1200000)
            ->assertJsonPath('data.fasilitas.0.nama_fasilitas', 'WiFi');

        $res2 = $this->actingAs($this->owner, 'sanctum')
            ->postJson("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'                => 'Kamar Deluxe Eksklusif',
                'nomor_kamar'               => 'D-01',
                'tipe_kamar'                => 'deluxe',
                'lantai'                    => '2',
                'ukuran_kamar'              => '4x4 m',
                'harga_sewa_per_bulan'      => 2000000,
                'biaya_listrik_air'         => 150000,
                'biaya_kebersihan_keamanan' => 100000,
                'diskon_persen'             => 10,
                'diskon_nominal'            => 0,
                'kapasitas_maks'            => 2,
                'jumlah_unit'               => 2,
                'sisa_unit'                 => 2,
                'status_kamar'              => 'tersedia',
                'fasilitas_ids'             => [$ac->fasilitas_id],
                'fasilitas'                 => ['Kamar Mandi Dalam'],
            ]);

        $res2->assertStatus(201)
            ->assertJsonPath('data.harga.sewa_per_bulan_setelah_diskon', 1800000)
            ->assertJsonPath('data.harga.ada_promo', true);

        $this->kost->refresh();
        $this->assertEquals(5, $this->kost->jumlah_kamar);
        $this->assertEquals(4, $this->kost->sisa_kamar);
        $this->assertEquals(1200000, $this->kost->harga);
        $this->assertEquals('Tersedia', $this->kost->status_kamar);

        $detailKostRes = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/view-kost-details/{$this->kost->kost_id}");

        $detailKostRes->assertStatus(200)
            ->assertJsonCount(2, 'data.kamars');
    }

    public function test_owner_can_upload_multiple_kamar_media_update_set_utama_and_delete_media(): void
    {
        Storage::fake('public');

        $foto1 = UploadedFile::fake()->image('kamar-1.jpg', 800, 600);
        $foto2 = UploadedFile::fake()->image('kamar-2.jpg', 800, 600);

        $createRes = $this->actingAs($this->owner, 'sanctum')
            ->post("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Kamar Media Lengkap',
                'harga_sewa_per_bulan' => 1500000,
                'foto_kamar'           => [$foto1, $foto2],
            ], ['Accept' => 'application/json']);

        $createRes->assertStatus(201)
            ->assertJsonCount(2, 'data.media')
            ->assertJsonPath('data.media.0.is_utama', true)
            ->assertJsonPath('data.media.1.is_utama', false);

        $kamarId = $createRes->json('data.id');
        $media1Id = $createRes->json('data.media.0.id');
        $media2Id = $createRes->json('data.media.1.id');

        $kamar = Kamar::with('media')->findOrFail($kamarId);
        $media1Path = $kamar->media->firstWhere('id', $media1Id)->file_path;
        Storage::disk('public')->assertExists($media1Path);

        $foto3 = UploadedFile::fake()->image('kamar-3.png', 800, 600);

        $updateRes = $this->actingAs($this->owner, 'sanctum')
            ->post("/api/owner/rooms/{$kamarId}", [
                'nama_kamar'      => 'Kamar Media Updated',
                'hapus_media_ids' => [$media1Id],
                'foto_utama_id'   => $media2Id,
                'media'           => [$foto3],
            ], ['Accept' => 'application/json']);

        $updateRes->assertStatus(200)
            ->assertJsonPath('data.nama_kamar', 'Kamar Media Updated')
            ->assertJsonCount(2, 'data.media')
            ->assertJsonPath('data.media.0.id', $media2Id)
            ->assertJsonPath('data.media.0.is_utama', true);

        Storage::disk('public')->assertMissing($media1Path);
    }

    public function test_owner_cannot_manage_kamar_of_another_owners_kost_anti_idor(): void
    {
        $kamar = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Private',
            'harga_sewa_per_bulan' => 1500000,
        ]);

        $this->actingAs($this->otherOwner, 'sanctum')
            ->postJson("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Penyusup',
                'harga_sewa_per_bulan' => 500000,
            ])
            ->assertStatus(403);

        $this->actingAs($this->otherOwner, 'sanctum')
            ->patchJson("/api/owner/rooms/{$kamar->kamar_id}", [
                'nama_kamar' => 'Ubah Illegal',
            ])
            ->assertStatus(403);

        $this->actingAs($this->otherOwner, 'sanctum')
            ->deleteJson("/api/owner/rooms/{$kamar->kamar_id}")
            ->assertStatus(403);

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Penghuni Tidak Boleh',
                'harga_sewa_per_bulan' => 500000,
            ])
            ->assertStatus(403);
    }

    public function test_kamar_pricing_discount_duration_and_two_person_simulation_with_v1_parity(): void
    {
        $kamar = Kamar::create([
            'kost_id'                   => $this->kost->kost_id,
            'nama_kamar'                => 'Kamar Simulasi Promo',
            'harga_sewa_per_bulan'      => 10000,
            'biaya_listrik_air'         => 5000,
            'biaya_kebersihan_keamanan' => 2000,
            'diskon_persen'             => 10,
            'diskon_nominal'            => 1000,
            'kapasitas_maks'            => 2,
            'jumlah_unit'               => 2,
            'sisa_unit'                 => 2,
            'status_kamar'              => 'tersedia',
        ]);

        foreach (['/api/rooms', '/api/v1/rooms'] as $prefix) {
            $res = $this->getJson("{$prefix}/{$kamar->kamar_id}?durasi_bulan=2&jumlah_orang=2");

            $res->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.harga.sewa_per_bulan', 10000)
                ->assertJsonPath('data.harga.sewa_per_bulan_setelah_diskon', 8000)
                ->assertJsonPath('data.simulasi_harga.durasi_bulan', 2)
                ->assertJsonPath('data.simulasi_harga.jumlah_orang', 2)
                ->assertJsonPath('data.simulasi_harga.jumlah_input_nama', 2)
                ->assertJsonCount(2, 'data.simulasi_harga.input_nama_penghuni')
                ->assertJsonPath('data.simulasi_harga.input_nama_penghuni.0.field', 'nama_penghuni_1')
                ->assertJsonPath('data.simulasi_harga.input_nama_penghuni.1.field', 'nama_penghuni_2')
                ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 16000)
                ->assertJsonPath('data.simulasi_harga.rincian.subtotal_listrik_air', 20000)
                ->assertJsonPath('data.simulasi_harga.rincian.subtotal_kebersihan', 4000)
                ->assertJsonPath('data.simulasi_harga.total_tagihan', 40000);
        }
    }

    public function test_filter_kamar_by_tipe_status_harga_and_fasilitas(): void
    {
        $ac = Fasilitas::create(['nama_fasilitas' => 'AC']);
        $kipas = Fasilitas::create(['nama_fasilitas' => 'Kipas']);

        $deluxe = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Deluxe AC',
            'tipe_kamar'           => 'deluxe',
            'harga_sewa_per_bulan' => 2200000,
            'kapasitas_maks'       => 2,
            'status_kamar'         => 'tersedia',
        ]);
        $deluxe->fasilitas()->attach($ac->fasilitas_id);

        $ekonomi = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Ekonomi Kipas',
            'tipe_kamar'           => 'ekonomi',
            'harga_sewa_per_bulan' => 900000,
            'kapasitas_maks'       => 1,
            'status_kamar'         => 'maintenance',
        ]);
        $ekonomi->fasilitas()->attach($kipas->fasilitas_id);

        $res = $this->getJson("/api/kosts/{$this->kost->kost_id}/rooms?tipe_kamar=deluxe&status_kamar=tersedia&harga_max=2500000&fasilitas=AC");

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $deluxe->kamar_id);

        $ownerRes = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/rooms');

        $ownerRes->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_owner_delete_kamar_resyncs_kost_and_cleans_media_files(): void
    {
        Storage::fake('public');

        $create1 = $this->actingAs($this->owner, 'sanctum')
            ->post("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Kamar Satu',
                'harga_sewa_per_bulan' => 1000000,
                'jumlah_unit'          => 2,
                'sisa_unit'            => 2,
                'media'                => [UploadedFile::fake()->image('satu.jpg')],
            ], ['Accept' => 'application/json']);

        $create2 = $this->actingAs($this->owner, 'sanctum')
            ->post("/api/owner/kosts/{$this->kost->kost_id}/rooms", [
                'nama_kamar'           => 'Kamar Dua',
                'harga_sewa_per_bulan' => 1800000,
                'jumlah_unit'          => 3,
                'sisa_unit'            => 1,
            ], ['Accept' => 'application/json']);

        $kamar1Id = $create1->json('data.id');
        $kamar2Id = $create2->json('data.id');
        $mediaPath = Kamar::with('media')->findOrFail($kamar1Id)->media->first()->file_path;

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/rooms/{$kamar1Id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        Storage::disk('public')->assertMissing($mediaPath);
        $this->assertDatabaseMissing('kamar', ['kamar_id' => $kamar1Id]);

        $this->kost->refresh();
        $this->assertEquals(3, $this->kost->jumlah_kamar);
        $this->assertEquals(1, $this->kost->sisa_kamar);
        $this->assertEquals(1800000, $this->kost->harga);

        $this->actingAs($this->owner, 'sanctum')
            ->deleteJson("/api/owner/rooms/{$kamar2Id}")
            ->assertStatus(200);

        $this->kost->refresh();
        $this->assertEquals(0, $this->kost->jumlah_kamar);
        $this->assertEquals(0, $this->kost->sisa_kamar);
    }

    public function test_owner_assigns_kamar_on_approval_and_tenant_checkout_paid_status(): void
    {
        $kamar = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Pasutri',
            'nomor_kamar'          => 'P-01',
            'harga_sewa_per_bulan' => 1000000,
            'biaya_listrik_air'    => 100000,
            'kapasitas_maks'       => 2,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        // 1. Tenant ajukan reservasi tanpa memilih kamar -> harga masih estimasi,
        //    owner yang akan menentukan kamar saat menyetujui.
        $rentRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/rent/{$this->kost->kost_id}", [
                'tanggal_masuk'   => '01/12/2026',
                'durasi_bulan'    => 2,
                'jumlah_penghuni' => 2,
                'nama_penghuni'   => ['Budi Santoso', 'Andi Wijaya'],
            ]);

        $rentRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.kamar_id', null)
            ->assertJsonPath('data.jumlah_penghuni', 2)
            ->assertJsonPath('data.total_harga', 2000000)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_pembayaran', 'belum_ditagih')
            ->assertJsonPath('data.sudah_lunas', false);

        $kostUserId = $rentRes->json('data.id');

        // Owner lihat daftar reservasi -> muncul & belum lunas; owner lain tidak bisa melihat (scoped)
        $this->actingAs($this->otherOwner, 'sanctum')
            ->getJson('/api/owner/view-reservation')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/view-reservation')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kostUserId)
            ->assertJsonPath('data.0.sudah_lunas', false)
            ->assertJsonPath('data.0.status_pembayaran', 'belum_ditagih');

        // Anti-IDOR: owner lain dilarang menyetujui reservasi kost milik owner ini
        $this->actingAs($this->otherOwner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$kostUserId}", ['status' => 'disetujui'])
            ->assertStatus(403);

        // 2. Owner menyetujui + memilih kamar -> tagihan dibuat dengan harga kamar,
        //    stok berkurang, notif "Segera Lakukan Pembayaran" dikirim ke tenant.
        $approveRes = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/update_status/{$kostUserId}", [
                'status'   => 'disetujui',
                'kamar_id' => $kamar->kamar_id,
            ]);

        $approveRes->assertStatus(200)
            ->assertJsonPath('data.status', 'disetujui')
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id)
            ->assertJsonPath('data.total_harga', 2400000)
            ->assertJsonPath('data.status_pembayaran', 'menunggu_pembayaran')
            ->assertJsonPath('data.sudah_lunas', false);

        $tagihanId = $approveRes->json('data.tagihan_id');
        $this->assertNotEmpty($tagihanId);

        $kamar->refresh();
        $this->assertEquals(1, $kamar->sisa_unit);

        // Cek notifikasi masuk di owner ketika reservasi diajukan
        $ownerNotifRes = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/notifications');
        $ownerNotifRes->assertStatus(200);
        $this->assertNotNull(
            collect($ownerNotifRes->json('data'))->firstWhere('referensi.id', (string) $kostUserId)
        );

        // Cek notifikasi masuk di tenant & memiliki link action pembayaran
        $notifRes = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/notifications');

        $notifRes->assertStatus(200);
        $notifItem = collect($notifRes->json('data'))->firstWhere('referensi.id', $tagihanId);
        $this->assertNotNull($notifItem);
        $this->assertStringContainsString('Segera Lakukan Pembayaran', $notifItem['judul']);
        $this->assertEquals("/api/tenant/invoices/{$tagihanId}/checkout", $notifItem['actions'][0]['url']);
        $this->assertEquals($tagihanId, $notifItem['data_tambahan']['tagihan_id']);

        // 3. Tenant klik tombol bayar (checkout) -> status sedang_diproses, lalu bayar via webhook -> lunas
        $checkoutRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson($notifItem['actions'][0]['url'], [
                'metode_pembayaran' => 'bca_va',
            ]);

        $checkoutRes->assertStatus(201)
            ->assertJsonPath('data.tagihan.status', 'sedang_diproses');

        $orderId = $checkoutRes->json('data.transaksi.order_id');

        $this->postJson('/api/payment/midtrans/webhook', [
            'order_id'           => $orderId,
            'transaction_status' => 'settlement',
            'fraud_status'       => 'accept',
        ])->assertStatus(200);

        // 4. Owner mengecek ulang di filter-reservation?status_pembayaran=lunas -> sudah lunas!
        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/filter-reservation?status_pembayaran=lunas')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $kostUserId)
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.status_pembayaran', 'lunas')
            ->assertJsonPath('data.0.sudah_lunas', true);
    }

    public function test_tagihan_sewa_and_laporan_kerusakan_support_nullable_kamar_id_and_reject_mismatched_kost(): void
    {
        $kamar = Kamar::create([
            'kost_id'                   => $this->kost->kost_id,
            'nama_kamar'                => 'Kamar B-02',
            'nomor_kamar'               => 'B-02',
            'harga_sewa_per_bulan'      => 1600000,
            'biaya_listrik_air'         => 100000,
            'biaya_kebersihan_keamanan' => 50000,
            'status_kamar'              => 'tersedia',
        ]);

        $otherKost = Kost::create([
            'user_id'      => $this->otherOwner->id,
            'nama_kost'    => 'Kost Lain',
            'jumlah_kamar' => 1,
            'status_kamar' => 'tersedia',
        ]);
        $otherKamar = Kamar::create([
            'kost_id'              => $otherKost->kost_id,
            'nama_kamar'           => 'Kamar Lain',
            'harga_sewa_per_bulan' => 900000,
            'status_kamar'         => 'tersedia',
        ]);

        $tagihanRes = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/invoices', [
                'user_id'              => $this->penghuni->id,
                'kost_id'              => $this->kost->kost_id,
                'kamar_id'             => $kamar->kamar_id,
                'periode_sewa_mulai'   => '2026-12-01',
                'periode_sewa_selesai' => '2026-12-31',
                'jatuh_tempo'          => '2026-12-05',
            ]);

        $tagihanRes->assertStatus(201)
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id)
            ->assertJsonPath('data.kamar_nomor', 'B-02')
            ->assertJsonPath('data.kamar.nama_kamar', 'Kamar B-02')
            ->assertJsonPath('data.rincian_biaya.total_tagihan', 1750000);

        KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $kamar->kamar_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1750000,
            'status'         => 'disetujui',
        ]);

        $laporanRes = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/damage-reports', [
                'kost_id'   => $this->kost->kost_id,
                'kamar_id'  => $kamar->kamar_id,
                'kategori'  => 'ac_pendingin',
                'judul'     => 'AC kamar B-02 bocor',
                'deskripsi' => 'Air menetes dari unit indoor sejak kemarin malam.',
            ]);

        $laporanRes->assertStatus(201)
            ->assertJsonPath('data.kamar_id', $kamar->kamar_id)
            ->assertJsonPath('data.kamar_nomor', 'B-02')
            ->assertJsonPath('data.kamar.nama_kamar', 'Kamar B-02');

        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/damage-reports', [
                'kost_id'   => $this->kost->kost_id,
                'kamar_id'  => $otherKamar->kamar_id,
                'kategori'  => 'kelistrikan_lampu',
                'judul'     => 'Salah kamar kost',
                'deskripsi' => 'Kamar dari kost lain tidak boleh terhubung.',
            ])
            ->assertStatus(422);
    }

    public function test_admin_verification_kost_endpoint_updates_status(): void
    {
        $kostBaru = Kost::create([
            'user_id'           => $this->owner->id,
            'nama_kost'         => 'Kost Baru Menunggu Verifikasi',
            'jumlah_kamar'      => 2,
            'status_kamar'      => 'tersedia',
            'status_verifikasi' => 'pending',
        ]);

        $res = $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/admin/verification-kost/{$kostBaru->kost_id}", [
                'status' => 'terverifikasi',
            ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status_verifikasi', 'terverifikasi');
    }
}
