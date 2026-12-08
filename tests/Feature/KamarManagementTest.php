<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Enums\StatusTagihan;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\LaporanKerusakan;
use App\Models\Role;
use App\Models\TagihanSewa;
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

    public function test_kamar_dan_properti_menampilkan_penghuni_aktif_dan_kosong_jika_tidak_disewa(): void
    {
        $kamar = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Mawar 01',
            'nomor_kamar'          => 'M-01',
            'harga_sewa_per_bulan' => 1500000,
            'kapasitas_maks'       => 2,
            'jumlah_unit'          => 2,
            'sisa_unit'            => 2,
            'status_kamar'         => 'tersedia',
        ]);

        // 1. Belum ada penghuni atau baru pending -> penghuni null, penghuni_list []
        $pendingRent = KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $kamar->kamar_id,
            'tanggal_masuk'  => '2026-12-01',
            'durasi_bulan'   => 1,
            'tanggal_keluar' => '2027-01-01',
            'total_harga'    => 1500000,
            'status'         => 'pending',
        ]);

        foreach ([
            '/api/owner/rooms',
            "/api/owner/kosts/{$this->kost->kost_id}/rooms",
            "/api/owner/rooms/{$kamar->kamar_id}",
        ] as $endpoint) {
            $res = $this->actingAs($this->owner, 'sanctum')->getJson($endpoint);
            $res->assertStatus(200);

            if (str_ends_with($endpoint, $kamar->kamar_id)) {
                $res->assertJsonPath('data.penghuni', null)
                    ->assertJsonCount(0, 'data.penghuni_list');
            } else {
                $res->assertJsonPath('data.0.penghuni', null)
                    ->assertJsonCount(0, 'data.0.penghuni_list');
            }
        }

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/view-all')
            ->assertStatus(200)
            ->assertJsonPath('data.0.kamars.0.penghuni', null)
            ->assertJsonCount(0, 'data.0.kamars.0.penghuni_list');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-kost-details/{$this->kost->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.kamars.0.penghuni', null)
            ->assertJsonCount(0, 'data.kamars.0.penghuni_list');

        // 2. Penghuni disetujui, punya avatar lokal, tagihan lunas & 1 tiket kerusakan aktif -> muncul lengkap
        Storage::fake('public');
        Storage::disk('public')->put('avatars/tenant.webp', 'fake-webp-content');

        $this->penghuni->update([
            'name'   => 'Andi Penghuni',
            'avatar' => 'avatars/tenant.webp',
        ]);

        $tagihan = TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_id'             => $kamar->kamar_id,
            'kamar_nomor'          => 'M-01',
            'periode_sewa_mulai'   => '2026-12-01',
            'periode_sewa_selesai' => '2027-01-01',
            'jatuh_tempo'          => now()->addDays(3),
            'biaya_sewa'           => 1500000,
            'total_tagihan'        => 1500000,
            'status'               => StatusTagihan::LUNAS->value,
            'tanggal_bayar'        => now(),
        ]);

        $pendingRent->update([
            'status'          => 'disetujui',
            'tagihan_id'      => $tagihan->id,
            'jumlah_penghuni' => 2,
            'nama_penghuni'   => ['Andi Penghuni', 'Budi'],
        ]);

        $tiket = LaporanKerusakan::create([
            'user_id'     => $this->penghuni->id,
            'kost_id'     => $this->kost->kost_id,
            'kamar_id'    => $kamar->kamar_id,
            'kamar_nomor' => 'M-01',
            'kategori'    => 'pipa_kamar_mandi',
            'judul'       => 'Kran Air Kamar Mandi Bocor',
            'deskripsi'   => 'Kran wastafel terus menetes.',
            'status'      => StatusLaporanKerusakan::MENUNGGU->value,
            'prioritas'   => 'tinggi',
        ]);

        $kamarKosong = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Melati Kosong',
            'nomor_kamar'          => 'M-02',
            'harga_sewa_per_bulan' => 1800000,
            'status_kamar'         => 'tersedia',
        ]);

        $expectedAvatar = Storage::disk('public')->url('avatars/tenant.webp');

        foreach ([
            '/api/owner/rooms?search=Andi',
            "/api/owner/kosts/{$this->kost->kost_id}/rooms?ada_tiket=1",
        ] as $endpoint) {
            $this->actingAs($this->owner, 'sanctum')
                ->getJson($endpoint)
                ->assertStatus(200)
                ->assertJsonCount(1, 'data')
                ->assertJsonCount(1, 'data.0.penghuni_list')
                ->assertJsonPath('data.0.id', $kamar->kamar_id)
                ->assertJsonPath('data.0.penghuni.id', $this->penghuni->id)
                ->assertJsonPath('data.0.penghuni.nama', 'Andi Penghuni')
                ->assertJsonPath('data.0.penghuni.name', 'Andi Penghuni')
                ->assertJsonPath('data.0.penghuni.inisial', 'AP')
                ->assertJsonPath('data.0.penghuni.email', $this->penghuni->email)
                ->assertJsonPath('data.0.penghuni.phone_number', $this->penghuni->phone_number)
                ->assertJsonPath('data.0.penghuni.avatar', $expectedAvatar)
                ->assertJsonPath('data.0.penghuni.status_sewa', 'disetujui')
                ->assertJsonPath('data.0.penghuni.status_pembayaran', StatusTagihan::LUNAS->value)
                ->assertJsonPath('data.0.penghuni.sudah_lunas', true)
                ->assertJsonPath('data.0.penghuni.label_pembayaran', 'Lunas Bulan Ini')
                ->assertJsonPath('data.0.penghuni.masa_sewa_label', 'Hingga Jan 2027 (1 Bln)')
                ->assertJsonPath('data.0.penghuni.tagihan.id', $tagihan->id)
                ->assertJsonPath('data.0.jumlah_tiket_aktif', 1)
                ->assertJsonPath('data.0.tiket_aktif.0.id', $tiket->id)
                ->assertJsonPath('data.0.tiket_aktif.0.judul', 'Kran Air Kamar Mandi Bocor');
        }

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/rooms/{$kamar->kamar_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.penghuni.id', $this->penghuni->id)
            ->assertJsonPath('data.penghuni.inisial', 'AP')
            ->assertJsonPath('data.penghuni.label_pembayaran', 'Lunas Bulan Ini')
            ->assertJsonPath('data.penghuni.masa_sewa_label', 'Hingga Jan 2027 (1 Bln)')
            ->assertJsonPath('data.penghuni.avatar', $expectedAvatar)
            ->assertJsonPath('data.jumlah_tiket_aktif', 1)
            ->assertJsonCount(1, 'data.penghuni_list');

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/rooms/{$kamarKosong->kamar_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.penghuni', null)
            ->assertJsonCount(0, 'data.penghuni_list')
            ->assertJsonPath('data.jumlah_tiket_aktif', 0);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/view-all')
            ->assertStatus(200)
            ->assertJsonPath('data.0.kamars.0.penghuni.id', $this->penghuni->id)
            ->assertJsonPath('data.0.kamars.0.penghuni.nama', 'Andi Penghuni')
            ->assertJsonPath('data.0.kamars.0.penghuni.label_pembayaran', 'Lunas Bulan Ini')
            ->assertJsonPath('data.0.kamars.0.jumlah_tiket_aktif', 1);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-kost-details/{$this->kost->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.kamars.0.penghuni.id', $this->penghuni->id)
            ->assertJsonPath('data.kamars.0.penghuni.avatar', $expectedAvatar)
            ->assertJsonPath('data.kamars.0.penghuni.masa_sewa_label', 'Hingga Jan 2027 (1 Bln)')
            ->assertJsonCount(1, 'data.kamars.0.penghuni_list')
            ->assertJsonPath('data.kamars.1.penghuni', null)
            ->assertJsonCount(0, 'data.kamars.1.penghuni_list');

        // 3. OAuth avatar URL eksternal tidak dibungkus Storage::url
        $oauthUrl = 'https://lh3.googleusercontent.com/a/tenant-avatar';
        $this->penghuni->update(['avatar' => $oauthUrl]);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/rooms/{$kamar->kamar_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.penghuni.avatar', $oauthUrl);

        // 4. Jika status diubah ke ditolak -> kembali kosong
        $pendingRent->update(['status' => 'ditolak']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/rooms/{$kamar->kamar_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.penghuni', null)
            ->assertJsonCount(0, 'data.penghuni_list');
    }

    public function test_owner_with_multiple_kosts_can_switch_kost_rooms_and_blocks_other_owners(): void
    {
        $kos1 = $this->kost; // dimiliki $this->owner
        $kos2 = Kost::create([
            'user_id'      => $this->owner->id,
            'nama_kost'    => 'Kost Melati 2',
            'jumlah_kamar' => 2,
            'sisa_kamar'   => 2,
            'status_kamar' => 'Tersedia',
            'alamat'       => 'Jl. Thamrin No. 2, Jakarta',
            'harga'        => 1800000,
        ]);
        $kos3 = Kost::create([
            'user_id'      => $this->otherOwner->id,
            'nama_kost'    => 'Kost Eksternal Milik Owner Lain',
            'jumlah_kamar' => 1,
            'sisa_kamar'   => 1,
            'status_kamar' => 'Tersedia',
            'alamat'       => 'Jl. Kuningan No. 9, Jakarta',
            'harga'        => 2500000,
        ]);

        $kamarKos1A = Kamar::create([
            'kost_id'              => $kos1->kost_id,
            'nama_kamar'           => 'Kos 1 - Kamar A',
            'nomor_kamar'          => '1A',
            'harga_sewa_per_bulan' => 1200000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);
        $kamarKos1B = Kamar::create([
            'kost_id'              => $kos1->kost_id,
            'nama_kamar'           => 'Kos 1 - Kamar B',
            'nomor_kamar'          => '1B',
            'harga_sewa_per_bulan' => 1400000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);

        $kamarKos2A = Kamar::create([
            'kost_id'              => $kos2->kost_id,
            'nama_kamar'           => 'Kos 2 - Kamar A',
            'nomor_kamar'          => '2A',
            'harga_sewa_per_bulan' => 1800000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);

        $kamarKos3 = Kamar::create([
            'kost_id'              => $kos3->kost_id,
            'nama_kamar'           => 'Kos 3 - Kamar Rahasia',
            'nomor_kamar'          => '3A',
            'harga_sewa_per_bulan' => 2500000,
            'jumlah_unit'          => 1,
            'sisa_unit'            => 1,
            'status_kamar'         => 'tersedia',
        ]);

        // 1. Daftar kost milik owner hanya menampilkan Kos 1 & Kos 2 (tidak pernah Kos 3 milik owner lain)
        foreach (['/api/owner/kost-owner', '/api/owner/view-all', '/api/owner/view-all-details'] as $listUrl) {
            $res = $this->actingAs($this->owner, 'sanctum')->getJson($listUrl);
            $res->assertStatus(200)->assertJsonCount(2, 'data');

            $returnedIds = collect($res->json('data'))->pluck('id')->all();
            $this->assertContains($kos1->kost_id, $returnedIds);
            $this->assertContains($kos2->kost_id, $returnedIds);
            $this->assertNotContains($kos3->kost_id, $returnedIds);
        }

        // 2. Tanpa filter kost_id: muncul semua kamar Kos 1 & Kos 2 (3 kamar), bukan Kos 3
        $allOwnerRooms = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/rooms')
            ->assertStatus(200)
            ->assertJsonCount(3, 'data');
        $allRoomIds = collect($allOwnerRooms->json('data'))->pluck('id')->all();
        $this->assertNotContains($kamarKos3->kamar_id, $allRoomIds);

        // 3. Memilih Kos 1 -> hanya muncul kamar Kos 1
        foreach ([
            "/api/owner/rooms?kost_id={$kos1->kost_id}",
            "/api/owner/kosts/{$kos1->kost_id}/rooms",
        ] as $kos1RoomsUrl) {
            $res = $this->actingAs($this->owner, 'sanctum')
                ->getJson($kos1RoomsUrl)
                ->assertStatus(200)
                ->assertJsonCount(2, 'data');

            $ids = collect($res->json('data'))->pluck('id')->all();
            $this->assertEqualsCanonicalizing([$kamarKos1A->kamar_id, $kamarKos1B->kamar_id], $ids);
        }

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-kost-details/{$kos1->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $kos1->kost_id)
            ->assertJsonCount(2, 'data.kamars');

        // 4. Memilih Kos 2 -> hanya muncul kamar Kos 2
        foreach ([
            "/api/owner/rooms?kost_id={$kos2->kost_id}",
            "/api/owner/kosts/{$kos2->kost_id}/rooms",
        ] as $kos2RoomsUrl) {
            $this->actingAs($this->owner, 'sanctum')
                ->getJson($kos2RoomsUrl)
                ->assertStatus(200)
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $kamarKos2A->kamar_id);
        }

        $this->actingAs($this->owner, 'sanctum')
            ->getJson("/api/owner/view-kost-details/{$kos2->kost_id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $kos2->kost_id)
            ->assertJsonCount(1, 'data.kamars')
            ->assertJsonPath('data.kamars.0.id', $kamarKos2A->kamar_id);

        // 5. Anti-IDOR: owner tidak boleh mengakses kost atau kamar milik owner lain (Kos 3)
        foreach ([
            "/api/owner/rooms?kost_id={$kos3->kost_id}",
            "/api/owner/kosts/{$kos3->kost_id}/rooms",
            "/api/v1/owner/kosts/{$kos3->kost_id}/rooms",
            "/api/owner/rooms/{$kamarKos3->kamar_id}",
            "/api/owner/view-kost/{$kos3->kost_id}",
            "/api/owner/view-kost-details/{$kos3->kost_id}",
            "/api/owner/view-kost-details-full/{$kos3->kost_id}",
            "/api/owner/dashboard?kost_id={$kos3->kost_id}",
            "/api/owner/filter-reservation?kost_id={$kos3->kost_id}",
        ] as $forbiddenEndpoint) {
            $this->actingAs($this->owner, 'sanctum')
                ->getJson($forbiddenEndpoint)
                ->assertStatus(403)
                ->assertJson(['success' => false]);
        }

        // 6. Route admin, tenant, dan publik tetap berjalan normal
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/admin/kosts/{$kos3->kost_id}/rooms")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/kosts/{$kos3->kost_id}/rooms")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/kosts/{$kos3->kost_id}/rooms")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
}
