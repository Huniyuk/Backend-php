<?php

namespace Tests\Feature;

use App\Enums\KategoriKerusakan;
use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Enums\StatusTagihan;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\LaporanKerusakan;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;
    protected Kamar $kamar;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => RoleName::OWNER_KOS->value, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => RoleName::PENGHUNI_KOS->value, 'guard_name' => 'web']);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(RoleName::OWNER_KOS);

        $this->penghuni = User::factory()->create();
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kos Griya Asri Harmoni',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $this->kamar = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Eksklusif 204',
            'nomor_kamar'          => '204',
            'tipe_kamar'           => 'Tipe Eksklusif (AC + KM Dalam)',
            'lantai'               => '2',
            'harga_sewa_per_bulan' => 1850000,
            'jumlah_unit'          => 5,
            'sisa_unit'            => 4,
            'status_kamar'         => 'tersedia',
        ]);
    }

    public function test_penghuni_can_view_dashboard_summary_cards(): void
    {
        $masuk = now()->subDays(58)->toDateString();
        $keluar = now()->addDays(42)->toDateString();

        KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $this->kamar->kamar_id,
            'tanggal_masuk'  => $masuk,
            'durasi_bulan'   => 3,
            'tanggal_keluar' => $keluar,
            'total_harga'    => 5550000,
            'status'         => 'disetujui',
        ]);

        TagihanSewa::create([
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_id'             => $this->kamar->kamar_id,
            'kamar_nomor'          => '204',
            'periode_sewa_mulai'   => now()->startOfMonth()->toDateString(),
            'periode_sewa_selesai' => now()->endOfMonth()->toDateString(),
            'jatuh_tempo'          => now()->addDays(5)->endOfDay(),
            'biaya_sewa'           => 1850000,
            'total_tagihan'        => 1850000,
            'status'               => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
            'catatan'              => 'Sewa Juni + Listrik & Air',
        ]);

        LaporanKerusakan::create([
            'user_id'     => $this->penghuni->id,
            'kost_id'     => $this->kost->kost_id,
            'kamar_id'    => $this->kamar->kamar_id,
            'kamar_nomor' => '204',
            'kategori'    => [KategoriKerusakan::AC_PENDINGIN->value],
            'judul'       => 'Perbaikan AC Kamar',
            'deskripsi'   => 'Teknisi dijadwalkan',
            'status'      => StatusLaporanKerusakan::DALAM_PROSES->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/dashboard');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status_kamar' => [
                        'aktif'            => true,
                        'status_label'     => 'Aktif Terverifikasi',
                        'badge'            => 'Aktif',
                        'nama_kost'        => 'Kos Griya Asri Harmoni',
                        'nomor_kamar'      => '204',
                        'lantai'           => '2',
                        'tipe_kamar'       => 'Tipe Eksklusif (AC + KM Dalam)',
                        'ringkasan_lokasi' => 'Kos Griya Asri Harmoni, Lt. 2, No. 204',
                    ],
                    'sisa_masa_sewa' => [
                        'sisa_hari'            => 42,
                        'total_hari'           => 100,
                        'hari_terlewati'       => 58,
                        'persentase_terlewati' => 58,
                        'sudah_berakhir'       => false,
                    ],
                    'tagihan_bulan_ini' => [
                        'ada_tagihan'   => true,
                        'total_tagihan' => 1850000,
                        'status'        => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                    ],
                    'tiket_layanan_aktif' => [
                        'sedang_diproses' => 1,
                        'total_aktif'     => 1,
                    ],
                ],
            ]);
    }

    public function test_penghuni_can_extend_rent_and_generate_invoice(): void
    {
        $keluarAwal = now()->addDays(10)->startOfDay();

        $rent = KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $this->kamar->kamar_id,
            'tanggal_masuk'  => now()->subDays(20)->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => $keluarAwal->toDateString(),
            'total_harga'    => 1850000,
            'status'         => 'disetujui',
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/rent/extend', [
                'durasi_bulan' => 2,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'sewa' => [
                        'id'           => $rent->id,
                        'durasi_bulan' => 3,
                    ],
                    'tagihan' => [
                        'status'        => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                        'rincian_biaya' => [
                            'total_tagihan' => 3700000,
                        ],
                    ],
                ],
            ]);

        $this->assertDatabaseHas('kost_users', [
            'id'             => $rent->id,
            'durasi_bulan'   => 3,
            'tanggal_keluar' => $keluarAwal->copy()->addMonthsNoOverflow(2)->toDateString(),
        ]);
    }

    public function test_penghuni_without_active_rent_cannot_extend_rent(): void
    {
        $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/rent/extend', [
                'durasi_bulan' => 1,
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }
}
