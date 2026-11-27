<?php

namespace Tests\Feature;

use App\Enums\KategoriKerusakan;
use App\Enums\PrioritasLaporanKerusakan;
use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\LaporanKerusakan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanKerusakanTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $owner;
    protected User $penghuni;
    protected Kost $kost;
    protected Kamar $kamar;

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

        $this->penghuni = User::factory()->create([
            'phone_number' => '081234567890',
        ]);
        $this->penghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kos Griya Asri Harmoni',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'user_id'      => $this->owner->id,
        ]);

        $this->kamar = Kamar::create([
            'kost_id'              => $this->kost->kost_id,
            'nama_kamar'           => 'Kamar Deluxe 204',
            'nomor_kamar'          => '204',
            'harga_sewa_per_bulan' => 1500000,
            'jumlah_unit'          => 5,
            'sisa_unit'            => 5,
            'status_kamar'         => 'tersedia',
        ]);

        KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $this->kamar->kamar_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1500000,
            'status'         => 'disetujui',
        ]);
    }

    public function test_penghuni_can_create_laporan_kerusakan_with_proof_files(): void
    {
        Storage::fake('public');

        $file1 = UploadedFile::fake()->image('bukti1.jpg');
        $file2 = UploadedFile::fake()->create('bukti2.mp4', 1024, 'video/mp4');

        $payload = [
            'kategori'       => [
                KategoriKerusakan::AC_PENDINGIN->value,
                KategoriKerusakan::KELISTRIKAN_LAMPU->value,
            ],
            'judul'          => 'AC Tidak Dingin & Lampu Mati',
            'deskripsi'      => 'Hembusan AC tidak dingin dan lampu kamar sering berkedip.',
            'prioritas'      => PrioritasLaporanKerusakan::TINGGI->value,
            'kontak_pelapor' => '081234567890',
            'bukti_files'    => [$file1, $file2],
        ];

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/damage-reports', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Laporan kerusakan berhasil dikirim.',
                'data'    => [
                    'kategori'       => [
                        KategoriKerusakan::AC_PENDINGIN->value,
                        KategoriKerusakan::KELISTRIKAN_LAMPU->value,
                    ],
                    'judul'          => 'AC Tidak Dingin & Lampu Mati',
                    'status'         => StatusLaporanKerusakan::MENUNGGU->value,
                    'prioritas'      => PrioritasLaporanKerusakan::TINGGI->value,
                    'kamar_id'       => $this->kamar->kamar_id,
                    'kamar_nomor'    => '204',
                    'kontak_pelapor' => '081234567890',
                    'bukti_count'    => 2,
                    'kost'           => [
                        'kost_id' => $this->kost->kost_id,
                    ],
                ],
            ]);

        $laporanId = $response->json('data.id');
        $nomorTiket = $response->json('data.nomor_tiket');

        $this->assertStringStartsWith('PROP-', $nomorTiket);
        $this->assertDatabaseHas('laporan_kerusakan', [
            'id'          => $laporanId,
            'nomor_tiket' => $nomorTiket,
            'status'      => StatusLaporanKerusakan::MENUNGGU->value,
        ]);
        $this->assertDatabaseCount('laporan_kerusakan_files', 2);
    }

    public function test_penghuni_can_save_laporan_as_draft(): void
    {
        $payload = [
            'kost_id'     => $this->kost->kost_id,
            'kamar_nomor' => 'Kamar 204',
            'kategori'    => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'       => 'Kran Shower Bocor',
            'deskripsi'   => 'Air kran shower menetes terus menerus saat dimatikan.',
            'is_draft'    => true,
        ];

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/damage-reports', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Draft laporan kerusakan berhasil disimpan.',
                'data'    => [
                    'status' => StatusLaporanKerusakan::DRAFT->value,
                ],
            ]);
    }

    public function test_penghuni_can_get_list_laporan_with_counters_and_filters(): void
    {
        LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'     => 'AC Panas',
            'deskripsi' => 'Deskripsi keluhan ac',
            'status'    => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Kran Bocor',
            'deskripsi' => 'Deskripsi kran bocor',
            'status'    => StatusLaporanKerusakan::DALAM_PROSES->value,
        ]);

        LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::KELISTRIKAN_LAMPU->value,
            'judul'     => 'Lampu Mati',
            'deskripsi' => 'Deskripsi lampu mati',
            'status'    => StatusLaporanKerusakan::SELESAI->value,
        ]);

        LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::MEBEL_FURNITUR->value,
            'judul'     => 'Pintu Lemari Rusak',
            'deskripsi' => 'Deskripsi lemari rusak',
            'status'    => StatusLaporanKerusakan::DRAFT->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/damage-reports');

        $response->assertStatus(200)
            ->assertJson([
                'success'  => true,
                'counters' => [
                    'sedang_diproses' => 1,
                    'menunggu'        => 1,
                    'selesai'         => 1,
                    'total'           => 3,
                    'draft'           => 1,
                ],
            ]);

        $this->assertCount(3, $response->json('data'));

        $filterResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/damage-reports?status=dalam_proses');

        $filterResponse->assertStatus(200);
        $this->assertCount(1, $filterResponse->json('data'));
        $this->assertEquals('Kran Bocor', $filterResponse->json('data.0.judul'));

        $searchResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/damage-reports?search=Lampu');

        $searchResponse->assertStatus(200);
        $this->assertCount(1, $searchResponse->json('data'));
        $this->assertEquals('Lampu Mati', $searchResponse->json('data.0.judul'));
    }

    public function test_penghuni_can_get_dashboard_summary(): void
    {
        LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'     => 'AC Rusak Dashboard',
            'deskripsi' => 'Deskripsi ac',
            'status'    => StatusLaporanKerusakan::DALAM_PROSES->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/tenant/damage-reports/dashboard-summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'counters' => [
                    'sedang_diproses',
                    'menunggu',
                    'selesai',
                    'total',
                ],
                'data',
            ]);

        $this->assertEquals(1, $response->json('counters.sedang_diproses'));
        $this->assertCount(1, $response->json('data'));
    }

    public function test_penghuni_can_view_detail_laporan(): void
    {
        $laporan = LaporanKerusakan::create([
            'user_id'     => $this->penghuni->id,
            'kost_id'     => $this->kost->kost_id,
            'kamar_nomor' => '204',
            'kategori'    => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'       => 'Detail Test',
            'deskripsi'   => 'Deskripsi detail test',
            'status'      => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/damage-reports/{$laporan->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Detail data laporan kerusakan.',
                'data'    => [
                    'id'    => $laporan->id,
                    'judul' => 'Detail Test',
                ],
            ]);
    }

    public function test_penghuni_can_update_draft_and_submit_it(): void
    {
        $draft = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Draft Judul Awal',
            'deskripsi' => 'Deskripsi awal',
            'status'    => StatusLaporanKerusakan::DRAFT->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/damage-reports/{$draft->id}", [
                'judul'    => 'Judul Setelah Diupdate',
                'is_draft' => false,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'judul'  => 'Judul Setelah Diupdate',
                    'status' => StatusLaporanKerusakan::MENUNGGU->value,
                ],
            ]);
    }

    public function test_penghuni_cannot_update_in_progress_laporan(): void
    {
        $laporan = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'     => 'Sedang Ditangani',
            'deskripsi' => 'Deskripsi',
            'status'    => StatusLaporanKerusakan::DALAM_PROSES->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson("/api/tenant/damage-reports/{$laporan->id}", [
                'judul' => 'Mau Diubah',
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_penghuni_can_delete_draft_laporan(): void
    {
        $draft = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Draft Hapus',
            'deskripsi' => 'Deskripsi draft',
            'status'    => StatusLaporanKerusakan::DRAFT->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->deleteJson("/api/tenant/damage-reports/{$draft->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Draft laporan kerusakan berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('laporan_kerusakan', ['id' => $draft->id]);
    }

    public function test_penghuni_cannot_delete_submitted_laporan(): void
    {
        $laporan = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Bukan Draft',
            'deskripsi' => 'Deskripsi',
            'status'    => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->deleteJson("/api/tenant/damage-reports/{$laporan->id}");

        $response->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_admin_cannot_access_laporan_routes(): void
    {
        $laporan = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Kran Bocor',
            'deskripsi' => 'Deskripsi kran bocor',
            'status'    => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/damage-reports')
            ->assertStatus(404);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/owner/damage-reports')
            ->assertStatus(403);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/tenant/damage-reports/{$laporan->id}")
            ->assertStatus(403);
    }

    public function test_owner_cannot_access_or_update_laporan_from_another_owner_kost(): void
    {
        $otherOwner = User::factory()->create();
        $otherOwner->assignRole(RoleName::OWNER_KOS);

        $laporan = LaporanKerusakan::create([
            'user_id'   => $this->penghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Kerusakan Kos Milik Owner 1',
            'deskripsi' => 'Deskripsi',
            'status'    => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $indexResponse = $this->actingAs($otherOwner, 'sanctum')
            ->getJson('/api/owner/damage-reports');
        $indexResponse->assertStatus(200);
        $this->assertCount(0, $indexResponse->json('data'));

        $this->actingAs($otherOwner, 'sanctum')
            ->getJson("/api/owner/damage-reports/{$laporan->id}")
            ->assertStatus(403);

        $this->actingAs($otherOwner, 'sanctum')
            ->patchJson("/api/owner/damage-reports/{$laporan->id}/status", [
                'status' => StatusLaporanKerusakan::DALAM_PROSES->value,
            ])
            ->assertStatus(403);
    }

    public function test_penghuni_cannot_access_other_penghuni_laporan(): void
    {
        $otherPenghuni = User::factory()->create();
        $otherPenghuni->assignRole(RoleName::PENGHUNI_KOS);

        $otherLaporan = LaporanKerusakan::create([
            'user_id'   => $otherPenghuni->id,
            'kost_id'   => $this->kost->kost_id,
            'kategori'  => KategoriKerusakan::PIPA_KAMAR_MANDI->value,
            'judul'     => 'Milik Tetangga',
            'deskripsi' => 'Deskripsi tetangga',
            'status'    => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/tenant/damage-reports/{$otherLaporan->id}")
            ->assertStatus(403);
    }

    public function test_owner_can_view_laporan_for_their_kost_and_update_status(): void
    {
        $laporan = LaporanKerusakan::create([
            'user_id'     => $this->penghuni->id,
            'kost_id'     => $this->kost->kost_id,
            'kamar_nomor' => '204',
            'kategori'    => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'       => 'AC Rusak Milik Kos Owner',
            'deskripsi'   => 'Deskripsi ac',
            'status'      => StatusLaporanKerusakan::MENUNGGU->value,
        ]);

        $indexResponse = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/damage-reports');

        $indexResponse->assertStatus(200);
        $this->assertCount(1, $indexResponse->json('data'));

        $updateResponse = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/damage-reports/{$laporan->id}/status", [
                'status'             => StatusLaporanKerusakan::DALAM_PROSES->value,
                'nama_teknisi'       => 'Pak Bambang (Listrik & AC)',
                'catatan_penanganan' => 'Teknisi akan datang besok jam 10 pagi.',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'status'  => StatusLaporanKerusakan::DALAM_PROSES->value,
                    'teknisi' => [
                        'nama_teknisi'       => 'Pak Bambang (Listrik & AC)',
                        'catatan_penanganan' => 'Teknisi akan datang besok jam 10 pagi.',
                    ],
                ],
            ]);

        // Pastikan listener notifikasi status dipicu tanpa error (DALAM_PROSES)
        $this->assertDatabaseHas('notifikasi', [
            'user_id'     => $this->penghuni->id,
            'label_badge' => 'DALAM PENGERJAAN',
        ]);
    }

    public function test_validation_errors_when_creating_laporan(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/tenant/damage-reports', [
                'kategori'  => ['kategori_palsu'],
                'judul'     => '',
                'deskripsi' => '',
            ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['kategori.0', 'judul', 'deskripsi']);
    }

    public function test_penghuni_without_active_kost_cannot_access_or_create_laporan(): void
    {
        $penghuniTanpaKos = User::factory()->create();
        $penghuniTanpaKos->assignRole(RoleName::PENGHUNI_KOS);

        $this->actingAs($penghuniTanpaKos, 'sanctum')
            ->getJson('/api/tenant/damage-reports')
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->actingAs($penghuniTanpaKos, 'sanctum')
            ->getJson('/api/tenant/damage-reports/dashboard-summary')
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        $this->actingAs($penghuniTanpaKos, 'sanctum')
            ->postJson('/api/tenant/damage-reports', [
                'kategori'  => [KategoriKerusakan::AC_PENDINGIN->value],
                'judul'     => 'AC Rusak',
                'deskripsi' => 'Tidak bisa dingin',
            ])
            ->assertStatus(403)
            ->assertJson(['success' => false]);

        // Penghuni dengan status sewa masih pending juga belum punya akses
        KostUser::create([
            'user_id'        => $penghuniTanpaKos->id,
            'kost_id'        => $this->kost->kost_id,
            'kamar_id'       => $this->kamar->kamar_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1500000,
            'status'         => 'pending',
        ]);

        $this->actingAs($penghuniTanpaKos, 'sanctum')
            ->getJson('/api/tenant/damage-reports')
            ->assertStatus(403)
            ->assertJson(['success' => false]);
    }
}
