<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Kost;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailKamarHargaTest extends TestCase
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

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'user_id'                   => $this->owner->id,
            'nama_kost'                 => 'Kos Griya Asri Harmoni',
            'jumlah_kamar'              => 10,
            'sisa_kamar'                => 5,
            'status_kamar'              => 'tersedia',
            'alamat'                    => 'Jl. Kebagusan No. 15, Jakarta Selatan',
            'harga'                     => 1850000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 100000,
            'diskon_persen'             => 0,
            'diskon_nominal'            => 0,
            'kapasitas_per_kamar'       => 2,
            'deskripsi'                 => 'Kamar Deluxe Eksklusif',
        ]);
    }

    public function test_detail_kost_menampilkan_info_harga_dan_promo(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.harga.sewa_per_bulan', 1850000)
            ->assertJsonPath('data.harga.sewa_per_bulan_setelah_diskon', 1850000)
            ->assertJsonPath('data.harga.hemat_per_bulan', 0)
            ->assertJsonPath('data.harga.ada_promo', false)
            ->assertJsonPath('data.harga.biaya_listrik_air_per_orang', 150000)
            ->assertJsonPath('data.harga.biaya_kebersihan_keamanan', 100000)
            ->assertJsonPath('data.harga.kapasitas_per_kamar', 2);
    }

    public function test_simulasi_harga_default_1_bulan_1_orang(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}");

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        $this->assertEquals(1, $simulasi['durasi_bulan']);
        $this->assertEquals(1, $simulasi['jumlah_orang']);
        $this->assertEquals(1, $simulasi['jumlah_input_nama']);
        $this->assertCount(1, $simulasi['input_nama_penghuni']);
        // sewa: 1.850.000, listrik/air: 150.000 * 1 orang, kebersihan: 100.000
        $this->assertEquals(1850000, $simulasi['rincian']['subtotal_sewa']);
        $this->assertEquals(150000, $simulasi['rincian']['subtotal_listrik_air']);
        $this->assertEquals(100000, $simulasi['rincian']['subtotal_kebersihan']);
        $this->assertEquals(2100000, $simulasi['total_tagihan']);
    }

    public function test_harga_sewa_1_bulan_10000_menjadi_20000_untuk_2_bulan(): void
    {
        $kostSederhana = Kost::create([
            'user_id'                   => $this->owner->id,
            'nama_kost'                 => 'Kos Hemat 10rb',
            'jumlah_kamar'              => 5,
            'sisa_kamar'                => 5,
            'status_kamar'              => 'tersedia',
            'harga'                     => 10000,
            'biaya_listrik_air'         => 0,
            'biaya_kebersihan_keamanan' => 0,
            'diskon_persen'             => 0,
            'diskon_nominal'            => 0,
            'kapasitas_per_kamar'       => 2,
        ]);

        $res1 = $this->getJson("/api/lihat_detail_kost/{$kostSederhana->kost_id}?durasi_bulan=1");
        $res1->assertStatus(200)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 10000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 10000);

        $res2 = $this->getJson("/api/lihat_detail_kost/{$kostSederhana->kost_id}?durasi_bulan=2");
        $res2->assertStatus(200)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 20000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 20000);

        $res3 = $this->getJson("/api/lihat_detail_kost/{$kostSederhana->kost_id}?durasi_bulan=3");
        $res3->assertStatus(200)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 30000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 30000);
    }

    public function test_simulasi_harga_2_bulan_1_orang(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=2&jumlah_orang=1");

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        $this->assertEquals(2, $simulasi['durasi_bulan']);
        $this->assertEquals(1, $simulasi['jumlah_orang']);
        $this->assertEquals(3700000, $simulasi['rincian']['subtotal_sewa']);
        $this->assertEquals(300000, $simulasi['rincian']['subtotal_listrik_air']);
        $this->assertEquals(200000, $simulasi['rincian']['subtotal_kebersihan']);
        $this->assertEquals(4200000, $simulasi['total_tagihan']);
    }

    public function test_pilih_2_orang_menghasilkan_2_inputan_nama_dan_update_biaya_listrik(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=2&jumlah_orang=2");

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        $this->assertEquals(2, $simulasi['durasi_bulan']);
        $this->assertEquals(2, $simulasi['jumlah_orang']);
        $this->assertEquals(2, $simulasi['jumlah_input_nama']);
        $this->assertCount(2, $simulasi['input_nama_penghuni']);
        $this->assertEquals('nama_penghuni_1', $simulasi['input_nama_penghuni'][0]['field']);
        $this->assertEquals('nama_penghuni_2', $simulasi['input_nama_penghuni'][1]['field']);

        // sewa: 1.850.000 * 2 = 3.700.000
        $this->assertEquals(3700000, $simulasi['rincian']['subtotal_sewa']);
        // listrik/air: 150.000 * 2 orang * 2 bulan = 600.000
        $this->assertEquals(600000, $simulasi['rincian']['subtotal_listrik_air']);
        // kebersihan: 100.000 * 2 = 200.000
        $this->assertEquals(200000, $simulasi['rincian']['subtotal_kebersihan']);
        // total: 4.500.000
        $this->assertEquals(4500000, $simulasi['total_tagihan']);
    }

    public function test_simulasi_harga_dengan_diskon_persen_dari_owner(): void
    {
        $this->kost->update(['diskon_persen' => 10]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=2&jumlah_orang=1");

        $response->assertStatus(200)
            ->assertJsonPath('data.harga.ada_promo', true)
            ->assertJsonPath('data.harga.sewa_per_bulan', 1850000)
            ->assertJsonPath('data.harga.hemat_per_bulan', 185000)
            ->assertJsonPath('data.harga.sewa_per_bulan_setelah_diskon', 1665000);

        $simulasi = $response->json('data.simulasi_harga');

        // Diskon 10% dari harga sewa 1.850.000 = 185.000/bulan -> netto 1.665.000/bulan
        // 2 bulan: sewa netto 3.330.000 + listrik 300.000 + kebersihan 200.000 = 3.830.000
        $this->assertEquals(10, $simulasi['rincian']['diskon_persen']);
        $this->assertEquals(185000, $simulasi['rincian']['diskon_per_bulan']);
        $this->assertEquals(370000, $simulasi['rincian']['total_diskon']);
        $this->assertEquals(3330000, $simulasi['rincian']['subtotal_sewa']);
        $this->assertEquals(3830000, $simulasi['total_tagihan']);
    }

    public function test_simulasi_harga_dengan_diskon_nominal_skala_multi_bulan(): void
    {
        $this->kost->update([
            'harga'                     => 1950000,
            'diskon_nominal'            => 100000,
            'biaya_listrik_air'         => 0,
            'biaya_kebersihan_keamanan' => 0,
        ]);

        // 1 bulan: 1.950.000 - 100.000 = 1.850.000 (sesuai UI Figma)
        $res1 = $this->getJson("/api/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=1");
        $res1->assertStatus(200)
            ->assertJsonPath('data.harga.ada_promo', true)
            ->assertJsonPath('data.harga.sewa_per_bulan', 1950000)
            ->assertJsonPath('data.harga.sewa_per_bulan_setelah_diskon', 1850000)
            ->assertJsonPath('data.harga.hemat_per_bulan', 100000)
            ->assertJsonPath('data.simulasi_harga.rincian.total_diskon', 100000)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 1850000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 1850000);

        // 2 bulan: 1.850.000 + 1.850.000 = 3.700.000 (total diskon = 200.000)
        $res2 = $this->getJson("/api/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=2");
        $res2->assertStatus(200)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa_asli', 3900000)
            ->assertJsonPath('data.simulasi_harga.rincian.total_diskon', 200000)
            ->assertJsonPath('data.simulasi_harga.rincian.subtotal_sewa', 3700000)
            ->assertJsonPath('data.simulasi_harga.total_tagihan', 3700000);
    }

    public function test_simulasi_harga_diskon_persen_dan_nominal_digabung(): void
    {
        $this->kost->update([
            'harga'                     => 1000000,
            'diskon_persen'             => 10,
            'diskon_nominal'            => 50000,
            'biaya_listrik_air'         => 150000,
            'biaya_kebersihan_keamanan' => 100000,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=1&jumlah_orang=1");

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        // Harga sewa 1.000.000 -> 10% (100.000) + nominal (50.000) = diskon 150.000/bln -> netto 850.000
        // Total 1 bln = 850.000 + 150.000 + 100.000 = 1.100.000
        $this->assertEquals(150000, $simulasi['rincian']['total_diskon']);
        $this->assertEquals(850000, $simulasi['rincian']['subtotal_sewa']);
        $this->assertEquals(1100000, $simulasi['total_tagihan']);
    }

    public function test_jumlah_orang_dibatasi_kapasitas_maks(): void
    {
        $kostSingle = Kost::create([
            'user_id'             => $this->owner->id,
            'nama_kost'           => 'Kos Single',
            'jumlah_kamar'        => 3,
            'status_kamar'        => 'tersedia',
            'harga'               => 800000,
            'kapasitas_per_kamar' => 1,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/lihat_detail_kost/{$kostSingle->kost_id}?durasi_bulan=1&jumlah_orang=2");

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        // Kapasitas maks 1 -> dibatasi ke 1 orang dan 1 input nama
        $this->assertEquals(1, $simulasi['jumlah_orang']);
        $this->assertEquals(1, $simulasi['kapasitas_maks']);
        $this->assertEquals(1, $simulasi['jumlah_input_nama']);
        $this->assertCount(1, $simulasi['input_nama_penghuni']);
    }

    public function test_owner_bisa_set_diskon_saat_buat_kost(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/owner/tambah_kost', [
                'nama_kost'                 => 'Kos Test Diskon',
                'jumlah_kamar'              => 5,
                'status_kamar'              => 'tersedia',
                'harga'                     => 1000000,
                'biaya_listrik_air'         => 100000,
                'biaya_kebersihan_keamanan' => 50000,
                'diskon_persen'             => 15,
                'diskon_nominal'            => 50000,
                'kapasitas_per_kamar'       => 3,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.harga', 1000000)
            ->assertJsonPath('data.harga_setelah_diskon', 800000)
            ->assertJsonPath('data.hemat_per_bulan', 200000)
            ->assertJsonPath('data.ada_promo', true);

        $kost = Kost::where('nama_kost', 'Kos Test Diskon')->first();
        $this->assertNotNull($kost);
        $this->assertEquals(1000000, $kost->harga);
        $this->assertEquals(100000, $kost->biaya_listrik_air);
        $this->assertEquals(50000, $kost->biaya_kebersihan_keamanan);
        $this->assertEquals(15, $kost->diskon_persen);
        $this->assertEquals(50000, $kost->diskon_nominal);
        $this->assertEquals(3, $kost->kapasitas_per_kamar);
    }

    public function test_owner_bisa_update_parsial_diskon_dan_reset_ke_nol(): void
    {
        $response = $this->actingAs($this->owner, 'sanctum')
            ->patchJson('/api/owner/ubah_kost', [
                'kost_id'           => $this->kost->kost_id,
                'diskon_persen'     => 20,
                'biaya_listrik_air' => 200000,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.diskon_persen', 20)
            ->assertJsonPath('data.biaya_listrik_air', 200000);

        $this->kost->refresh();
        $this->assertEquals(20, $this->kost->diskon_persen);
        $this->assertEquals(200000, $this->kost->biaya_listrik_air);

        // Reset diskon kembali ke 0
        $resetRes = $this->actingAs($this->owner, 'sanctum')
            ->patchJson('/api/owner/ubah_kost', [
                'kost_id'        => $this->kost->kost_id,
                'diskon_persen'  => 0,
                'diskon_nominal' => 0,
            ]);

        $resetRes->assertStatus(200)
            ->assertJsonPath('data.diskon_persen', 0)
            ->assertJsonPath('data.ada_promo', false);
    }

    public function test_detail_kost_via_public_route_menampilkan_harga_lengkap(): void
    {
        $response = $this->getJson("/api/lihat_detail_kost/{$this->kost->kost_id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.harga.sewa_per_bulan', 1850000)
            ->assertJsonPath('data.harga.biaya_listrik_air_per_orang', 150000)
            ->assertJsonPath('data.harga.biaya_kebersihan_keamanan', 100000)
            ->assertJsonPath('data.harga.kapasitas_per_kamar', 2)
            ->assertJsonStructure([
                'data' => [
                    'harga' => [
                        'sewa_per_bulan',
                        'sewa_per_bulan_setelah_diskon',
                        'hemat_per_bulan',
                        'ada_promo',
                        'biaya_listrik_air_per_orang',
                        'biaya_kebersihan_keamanan',
                        'diskon_persen',
                        'diskon_nominal',
                        'kapasitas_per_kamar',
                    ],
                    'simulasi_harga' => [
                        'durasi_bulan',
                        'jumlah_orang',
                        'kapasitas_maks',
                        'jumlah_input_nama',
                        'input_nama_penghuni',
                        'harga_sewa_per_bulan',
                        'harga_sewa_setelah_diskon',
                        'rincian' => [
                            'subtotal_sewa_asli',
                            'subtotal_sewa',
                            'subtotal_listrik_air',
                            'subtotal_kebersihan',
                            'subtotal',
                            'diskon_persen',
                            'diskon_nominal',
                            'diskon_per_bulan',
                            'total_diskon',
                        ],
                        'total_tagihan',
                    ],
                ],
            ]);
    }

    public function test_public_simulasi_harga_dengan_query_params(): void
    {
        $response = $this->getJson(
            "/api/lihat_detail_kost/{$this->kost->kost_id}?durasi_bulan=3&jumlah_orang=2"
        );

        $response->assertStatus(200);

        $simulasi = $response->json('data.simulasi_harga');

        $this->assertEquals(3, $simulasi['durasi_bulan']);
        $this->assertEquals(2, $simulasi['jumlah_orang']);
        $this->assertEquals(2, $simulasi['jumlah_input_nama']);
        $this->assertCount(2, $simulasi['input_nama_penghuni']);
        // sewa: 1.850.000 * 3 = 5.550.000
        $this->assertEquals(5550000, $simulasi['rincian']['subtotal_sewa']);
        // listrik: 150.000 * 2 * 3 = 900.000
        $this->assertEquals(900000, $simulasi['rincian']['subtotal_listrik_air']);
        // kebersihan: 100.000 * 3 = 300.000
        $this->assertEquals(300000, $simulasi['rincian']['subtotal_kebersihan']);
        // total: 6.750.000
        $this->assertEquals(6750000, $simulasi['total_tagihan']);
    }

    public function test_diskon_tidak_bisa_membuat_harga_negatif(): void
    {
        $this->kost->update([
            'harga'          => 100000,
            'diskon_nominal' => 500000,
        ]);

        $result = $this->kost->hitungSimulasiHarga(2, 1);

        $this->assertEquals(0, $result['harga_sewa_setelah_diskon']);
        $this->assertEquals(100000, $result['rincian']['diskon_per_bulan']);
        $this->assertEquals(200000, $result['rincian']['total_diskon']);
        $this->assertEquals(0, $result['rincian']['subtotal_sewa']);
    }
}
