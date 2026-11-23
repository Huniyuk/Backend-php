<?php

namespace Tests\Feature;

use App\Enums\KategoriKerusakan;
use App\Enums\PrioritasLaporanKerusakan;
use App\Enums\RoleName;
use App\Enums\StatusLaporanKerusakan;
use App\Models\Kost;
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
    }

    public function test_penghuni_can_create_laporan_kerusakan_with_proof_files(): void
    {
        Storage::fake('public');

        $file1 = UploadedFile::fake()->image('bukti1.jpg');
        $file2 = UploadedFile::fake()->create('bukti2.mp4', 1024, 'video/mp4');

        $payload = [
            'kost_id'        => $this->kost->kost_id,
            'kamar_nomor'    => 'Kamar 204 (Lantai 2)',
            'kategori'       => KategoriKerusakan::AC_PENDINGIN->value,
            'judul'          => 'AC Tidak Dingin & Meneteskan Air',
            'deskripsi'      => 'Hembusan AC tidak dingin hanya keluar angin biasa dan terdapat tetesan air di unit indoor.',
            'prioritas'      => PrioritasLaporanKerusakan::TINGGI->value,
            'kontak_pelapor' => '081234567890',
            'bukti_files'    => [$file1, $file2],
        ];

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/penghuni/laporan', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Laporan kerusakan berhasil dikirim.',
                'data'    => [
                    'kategori'       => KategoriKerusakan::AC_PENDINGIN->value,
                    'judul'          => 'AC Tidak Dingin & Meneteskan Air',
                    'status'         => StatusLaporanKerusakan::MENUNGGU->value,
                    'prioritas'      => PrioritasLaporanKerusakan::TINGGI->value,
                    'kamar_nomor'    => 'Kamar 204 (Lantai 2)',
                    'kontak_pelapor' => '081234567890',
                    'bukti_count'    => 2,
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
            ->postJson('/api/penghuni/laporan', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Draft laporan kerusakan berhasil disimpan.',
                'data'    => [
                    'status' => StatusLaporanKerusakan::DRAFT->value,
                ],
            ]);
    }

    public function test_penghuni_can_get_list_laporan_with_counters_and_filters(): void
    {
        // 1 Menunggu, 1 Dalam Proses, 1 Selesai, 1 Draft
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

        // List semua (default mengecualikan draft)
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/penghuni/laporan');

        $response->assertStatus(200)
            ->assertJson([
                'counters' => [
                    'sedang_diproses' => 1,
                    'menunggu'        => 1,
                    'selesai'         => 1,
                    'total'           => 3,
                    'draft'           => 1,
                ],
            ]);

        $this->assertCount(3, $response->json('data'));

        // Filter status dalam_proses
        $filterResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/penghuni/laporan?status=dalam_proses');

        $filterResponse->assertStatus(200);
        $this->assertCount(1, $filterResponse->json('data'));
        $this->assertEquals('Kran Bocor', $filterResponse->json('data.0.judul'));

        // Search query
        $searchResponse = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson('/api/penghuni/laporan?search=Lampu');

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
            ->getJson('/api/penghuni/laporan/dashboard-summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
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
            ->getJson("/api/penghuni/laporan/{$laporan->id}");

        $response->assertStatus(200)
            ->assertJson([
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
            ->postJson("/api/penghuni/laporan/{$draft->id}", [
                'judul'    => 'Judul Setelah Diupdate',
                'is_draft' => false,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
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
            ->postJson("/api/penghuni/laporan/{$laporan->id}", [
                'judul' => 'Mau Diubah',
            ]);

        $response->assertStatus(422);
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
            ->deleteJson("/api/penghuni/laporan/{$draft->id}");

        $response->assertStatus(200)
            ->assertJson([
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
            ->deleteJson("/api/penghuni/laporan/{$laporan->id}");

        $response->assertStatus(422);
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

        // Route admin laporan should no longer exist (404)
        $adminRouteResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/admin/laporan');
        $adminRouteResponse->assertStatus(404);

        // Admin attempting to access owner endpoint is rejected (403)
        $ownerEndpointResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/owner/laporan');
        $ownerEndpointResponse->assertStatus(403);

        // Admin attempting to access penghuni endpoint is rejected (403)
        $penghuniEndpointResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/penghuni/laporan/{$laporan->id}");
        $penghuniEndpointResponse->assertStatus(403);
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

        // Other owner views index - should not see this laporan
        $indexResponse = $this->actingAs($otherOwner, 'sanctum')
            ->getJson('/api/owner/laporan');
        $indexResponse->assertStatus(200);
        $this->assertCount(0, $indexResponse->json('data'));

        // Other owner attempts to view detail of another owner's kost report
        $detailResponse = $this->actingAs($otherOwner, 'sanctum')
            ->getJson("/api/owner/laporan/{$laporan->id}");
        $detailResponse->assertStatus(403);

        // Other owner attempts to update status of another owner's kost report
        $updateResponse = $this->actingAs($otherOwner, 'sanctum')
            ->patchJson("/api/owner/laporan/{$laporan->id}/status", [
                'status' => StatusLaporanKerusakan::DALAM_PROSES->value,
            ]);
        $updateResponse->assertStatus(403);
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

        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->getJson("/api/penghuni/laporan/{$otherLaporan->id}");

        $response->assertStatus(403);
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

        // Owner index
        $indexResponse = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/owner/laporan');

        $indexResponse->assertStatus(200);
        $this->assertCount(1, $indexResponse->json('data'));

        // Owner update status & assign technician
        $updateResponse = $this->actingAs($this->owner, 'sanctum')
            ->patchJson("/api/owner/laporan/{$laporan->id}/status", [
                'status'             => StatusLaporanKerusakan::DALAM_PROSES->value,
                'nama_teknisi'       => 'Pak Bambang (Listrik & AC)',
                'catatan_penanganan' => 'Teknisi akan datang besok jam 10 pagi.',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'data' => [
                    'status'  => StatusLaporanKerusakan::DALAM_PROSES->value,
                    'teknisi' => [
                        'nama_teknisi'       => 'Pak Bambang (Listrik & AC)',
                        'catatan_penanganan' => 'Teknisi akan datang besok jam 10 pagi.',
                    ],
                ],
            ]);
    }

    public function test_validation_errors_when_creating_laporan(): void
    {
        $response = $this->actingAs($this->penghuni, 'sanctum')
            ->postJson('/api/penghuni/laporan', [
                'kategori'  => 'kategori_palsu',
                'judul'     => '',
                'deskripsi' => '',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['kost_id', 'kategori', 'judul', 'deskripsi']);
    }
}
