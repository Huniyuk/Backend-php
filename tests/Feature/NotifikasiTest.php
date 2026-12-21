<?php

namespace Tests\Feature;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Kost;
use App\Models\Notifikasi;
use App\Models\Role;
use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $penghuni;
    protected User $otherPenghuni;
    protected User $owner;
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

        $this->otherPenghuni = User::factory()->create();
        $this->otherPenghuni->assignRole(RoleName::PENGHUNI_KOS);

        $this->kost = Kost::create([
            'nama_kost'    => 'Kost Griya Asri Harmoni',
            'jumlah_kamar' => 10,
            'status_kamar' => 'tersedia',
            'alamat'       => 'Jl. Harmoni No. 5',
            'harga'        => 1850000,
            'user_id'      => $this->owner->id,
        ]);
    }

    public function test_penghuni_dapat_melihat_daftar_notifikasi_termasuk_grouped_dan_counts(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan Sewa Bulan Maret Telah Terbit',
            'pesan'       => 'Segera bayar sebelum denda.',
            'created_at'  => now(),
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Pengumuman Pengurasan Toren Air',
            'pesan'       => 'Air akan dimatikan.',
            'dibaca_pada' => now(),
            'created_at'  => now()->subDay(),
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'message',
                'unread_total',
                'counts_by_category' => [
                    'semua',
                    'tagihan_pembayaran',
                    'info_kamar',
                    'laporan_keluhan',
                    'promo_komunitas',
                ],
                'grouped' => [
                    'hari_ini',
                    'kemarin',
                    'minggu_ini',
                    'lebih_lama',
                ],
                'data',
                'meta',
            ]);

        $this->assertEquals(1, $response->json('unread_total'));
        $this->assertEquals(2, $response->json('counts_by_category.semua'));
    }

    public function test_penghuni_dapat_filter_notifikasi_berdasarkan_kategori(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan Sewa',
            'pesan'       => 'Pesan tagihan',
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::PROMO_KOMUNITAS->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PROGRAM_EKSKLUSIF->value,
            'label_badge' => 'PROGRAM EKSKLUSIF',
            'judul'       => 'Promo Teman',
            'pesan'       => 'Pesan promo',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?kategori=' . KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value);

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Tagihan Sewa', $response->json('data.0.judul'));
    }

    public function test_penghuni_dapat_filter_notifikasi_berdasarkan_status_belum_dibaca(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Belum Dibaca',
            'pesan'       => 'Pesan',
            'dibaca_pada' => null,
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PEMBAYARAN_LUNAS->value,
            'label_badge' => 'PEMBAYARAN LUNAS',
            'judul'       => 'Sudah Dibaca',
            'pesan'       => 'Pesan',
            'dibaca_pada' => now(),
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?status=belum_dibaca');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Belum Dibaca', $response->json('data.0.judul'));
    }

    public function test_penghuni_dapat_mencari_notifikasi_dengan_keyword(): void
    {
        Notifikasi::create([
            'user_id'         => $this->penghuni->id,
            'kategori'        => KategoriNotifikasi::LAPORAN_KELUHAN->value,
            'tipe_badge'      => TipeBadgeNotifikasi::DALAM_PENGERJAAN->value,
            'label_badge'     => 'DALAM PENGERJAAN',
            'judul'           => 'Laporan Kerusakan AC Sedang Ditangani',
            'pesan'           => 'Teknisi Pak Joko telah ditugaskan.',
            'referensi_nomor' => '#TKT-402',
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Pengumuman Lain',
            'pesan'       => 'Tidak ada kata kunci.',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?search=TKT-402');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Laporan Kerusakan AC Sedang Ditangani', $response->json('data.0.judul'));
    }

    public function test_penghuni_dapat_melihat_summary_unread_untuk_navbar(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan',
            'pesan'       => 'Pesan',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications/summary');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_total', 1)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'unread_total',
                    'counts_by_category',
                    'latest_unread',
                ],
            ]);
    }

    public function test_penghuni_dapat_melihat_detail_dan_otomatis_tertandai_dibaca(): void
    {
        $notif = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan',
            'pesan'       => 'Pesan',
            'dibaca_pada' => null,
        ]);

        $this->assertNull($notif->dibaca_pada);

        $response = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications/' . $notif->id);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_read', true);

        $this->assertNotNull($notif->fresh()->dibaca_pada);
    }

    public function test_penghuni_dapat_menandai_satu_notifikasi_sebagai_dibaca(): void
    {
        $notif = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGAMANAN_AKUN->value,
            'label_badge' => 'PENGAMANAN AKUN',
            'judul'       => 'Profil Diperbarui',
            'pesan'       => 'Pesan',
            'dibaca_pada' => null,
        ]);

        $response = $this->actingAs($this->penghuni)
            ->patchJson("/api/tenant/notifications/{$notif->id}/mark-as-read");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertNotNull($notif->fresh()->dibaca_pada);
    }

    public function test_penghuni_dapat_menandai_semua_notifikasi_sebagai_dibaca(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan 1',
            'pesan'       => 'Pesan',
            'dibaca_pada' => null,
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Info 2',
            'pesan'       => 'Pesan',
            'dibaca_pada' => null,
        ]);

        $response = $this->actingAs($this->penghuni)
            ->postJson('/api/tenant/notifications/mark-all-as-read');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_dibaca', 2);

        $this->assertEquals(0, Notifikasi::where('user_id', $this->penghuni->id)->unread()->count());
    }

    public function test_penghuni_dapat_menghapus_notifikasi(): void
    {
        $notif = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::PROMO_KOMUNITAS->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PROGRAM_EKSKLUSIF->value,
            'label_badge' => 'PROGRAM EKSKLUSIF',
            'judul'       => 'Promo',
            'pesan'       => 'Pesan',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->deleteJson("/api/tenant/notifications/{$notif->id}");

        $response->assertStatus(200)
            ->assertJson(['success' => true]);
        $this->assertDatabaseMissing('notifikasi', ['id' => $notif->id]);
    }

    public function test_penghuni_tidak_dapat_mengakses_notifikasi_milik_orang_lain(): void
    {
        $notifOther = Notifikasi::create([
            'user_id'     => $this->otherPenghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Milik Orang Lain',
            'pesan'       => 'Rahasia',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->getJson("/api/tenant/notifications/{$notifOther->id}");

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    public function test_penghuni_dapat_mengambil_dan_mengubah_pengaturan_notifikasi(): void
    {
        $getRes = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications/settings');

        $getRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.notif_tagihan', true)
            ->assertJsonPath('data.notif_promo', true);

        $updateRes = $this->actingAs($this->penghuni)
            ->putJson('/api/tenant/notifications/settings', [
                'notif_promo'    => false,
                'whatsapp_notif' => true,
            ]);

        $updateRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.notif_promo', false)
            ->assertJsonPath('data.whatsapp_notif', true);
    }

    public function test_owner_dapat_broadcast_pengumuman_ke_penghuni_kostnya(): void
    {
        TagihanSewa::create([
            'nomor_tagihan'        => 'TAG-TEST-001',
            'user_id'              => $this->penghuni->id,
            'kost_id'              => $this->kost->kost_id,
            'kamar_nomor'          => 'Kamar 101',
            'periode_sewa_mulai'   => now()->startOfMonth(),
            'periode_sewa_selesai' => now()->endOfMonth(),
            'jatuh_tempo'          => now()->addDays(5),
            'biaya_sewa'           => 1850000,
            'total_tagihan'        => 1850000,
        ]);

        $response = $this->actingAs($this->owner)
            ->postJson('/api/owner/notifications/announcements', [
                'kost_id'     => $this->kost->kost_id,
                'judul'       => 'Pemberitahuan Air Bersih',
                'pesan'       => 'Toren air akan dikuras.',
                'label_badge' => 'PENGUMUMAN KOS',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('recipient_count', 1);

        $this->assertDatabaseHas('notifikasi', [
            'user_id'  => $this->penghuni->id,
            'judul'    => 'Pemberitahuan Air Bersih',
            'kategori' => KategoriNotifikasi::INFO_KAMAR->value,
        ]);
    }

    public function test_owner_dapat_melihat_daftar_notifikasi_miliknya(): void
    {
        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::KEUANGAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DANA_MASUK->value,
            'label_badge' => 'DANA MASUK',
            'judul'       => 'Pembayaran Sewa Diterima — Kamar 101',
            'pesan'       => 'Pembayaran sewa senilai Rp 1.850.000 telah masuk.',
        ]);

        $response = $this->actingAs($this->owner)
            ->getJson('/api/owner/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_total', 1)
            ->assertJsonPath('data.0.judul', 'Pembayaran Sewa Diterima — Kamar 101');
    }

    public function test_admin_dapat_melihat_daftar_notifikasi_sistem(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        Notifikasi::create([
            'user_id'     => $admin->id,
            'kategori'    => KategoriNotifikasi::VERIFIKASI->value,
            'tipe_badge'  => TipeBadgeNotifikasi::VERIFIKASI_LISTING->value,
            'label_badge' => 'VERIFIKASI KOST',
            'judul'       => 'Listing Kos Baru Memerlukan Verifikasi',
            'pesan'       => 'Owner Bambang mengajukan kos baru.',
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_total', 1)
            ->assertJsonPath('data.0.judul', 'Listing Kos Baru Memerlukan Verifikasi');
    }

    public function test_admin_dapat_melihat_semua_notifikasi_dari_penghuni_dan_owner(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        // Notifikasi untuk Penghuni
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan Sewa Penghuni Telah Terbit',
            'pesan'       => 'Harap bayar tepat waktu.',
        ]);

        // Notifikasi untuk Owner
        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::KEUANGAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DANA_MASUK->value,
            'label_badge' => 'DANA MASUK',
            'judul'       => 'Dana Sewa Masuk ke Rekening Owner',
            'pesan'       => 'Dana sewa kamar 101 telah diterima.',
        ]);

        // Notifikasi untuk Admin
        Notifikasi::create([
            'user_id'     => $admin->id,
            'kategori'    => KategoriNotifikasi::VERIFIKASI->value,
            'tipe_badge'  => TipeBadgeNotifikasi::VERIFIKASI_LISTING->value,
            'label_badge' => 'VERIFIKASI KOST',
            'judul'       => 'Listing Kos Baru Memerlukan Verifikasi',
            'pesan'       => 'Owner Bambang mengajukan kos baru.',
        ]);

        // Admin mengakses daftar notifikasi
        $response = $this->actingAs($admin)
            ->getJson('/api/admin/notifications');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('unread_total', 3)
            ->assertJsonPath('counts_by_category.semua', 3);

        $this->assertCount(3, $response->json('data'));

        // Cek bahwa semua judul notifikasi ada di daftar
        $titles = collect($response->json('data'))->pluck('judul')->all();
        $this->assertContains('Tagihan Sewa Penghuni Telah Terbit', $titles);
        $this->assertContains('Dana Sewa Masuk ke Rekening Owner', $titles);
        $this->assertContains('Listing Kos Baru Memerlukan Verifikasi', $titles);

        // Penghuni tetap hanya melihat 1 notifikasi miliknya sendiri
        $penghuniRes = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications');
        $penghuniRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertCount(1, $penghuniRes->json('data'));
        $this->assertEquals('Tagihan Sewa Penghuni Telah Terbit', $penghuniRes->json('data.0.judul'));

        // Owner tetap hanya melihat 1 notifikasi miliknya sendiri
        $ownerRes = $this->actingAs($this->owner)->getJson('/api/owner/notifications');
        $ownerRes->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertCount(1, $ownerRes->json('data'));
        $this->assertEquals('Dana Sewa Masuk ke Rekening Owner', $ownerRes->json('data.0.judul'));
    }

    public function test_admin_dapat_melihat_summary_mencakup_seluruh_notifikasi_sistem(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Notif Penghuni',
            'pesan'       => 'Pesan',
        ]);

        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::KEUANGAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DANA_MASUK->value,
            'label_badge' => 'DANA MASUK',
            'judul'       => 'Notif Owner',
            'pesan'       => 'Pesan',
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/notifications/summary');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_total', 2);
    }

    public function test_admin_dapat_filter_notifikasi_berdasarkan_role_target(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Notif Khusus Penghuni',
            'pesan'       => 'Pesan',
        ]);

        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::KEUANGAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DANA_MASUK->value,
            'label_badge' => 'DANA MASUK',
            'judul'       => 'Notif Khusus Owner',
            'pesan'       => 'Pesan',
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/admin/notifications?role=penghuni_kos');

        $response->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals('Notif Khusus Penghuni', $response->json('data.0.judul'));
    }

    public function test_owner_mendapat_notifikasi_saat_laporan_kerusakan_baru_masuk(): void
    {
        \App\Models\KostUser::create([
            'user_id'        => $this->penghuni->id,
            'kost_id'        => $this->kost->kost_id,
            'tanggal_masuk'  => now()->toDateString(),
            'durasi_bulan'   => 1,
            'tanggal_keluar' => now()->addMonth()->toDateString(),
            'total_harga'    => 1850000,
            'status'         => 'disetujui',
        ]);

        $response = $this->actingAs($this->penghuni)
            ->postJson('/api/tenant/damage-reports', [
                'kost_id'        => $this->kost->kost_id,
                'judul'          => 'Pipa Wastafel Bocor',
                'deskripsi'      => 'Air merembes ke lantai.',
                'kategori'       => 'pipa_kamar_mandi',
                'prioritas'      => 'tinggi',
                'kamar_nomor'    => 'Kamar 101',
                'kontak_pelapor' => '081234567890',
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('notifikasi', [
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::PENGHUNI->value,
            'tipe_badge'  => TipeBadgeNotifikasi::LAPORAN_BARU->value,
            'label_badge' => 'LAPORAN BARU',
        ]);
    }

    public function test_notifikasi_mendukung_pagination_dengan_page_dan_per_page(): void
    {
        // Buat 12 notifikasi untuk penghuni
        for ($i = 1; $i <= 12; $i++) {
            Notifikasi::create([
                'user_id'     => $this->penghuni->id,
                'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
                'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
                'label_badge' => 'PENGUMUMAN KOS',
                'judul'       => "Notifikasi Nomor {$i}",
                'pesan'       => "Isi pesan notifikasi ke-{$i}.",
                'created_at'  => now()->subMinutes(12 - $i),
            ]);
        }

        // 1. Ambil halaman 1 dengan per_page = 5
        $resPage1 = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?per_page=5&page=1');

        $resPage1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('pagination.current_page', 1);

        $this->assertCount(5, $resPage1->json('data'));

        // 2. Ambil halaman 2 dengan per_page = 5
        $resPage2 = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?per_page=5&page=2');

        $resPage2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.has_more', true);

        $this->assertCount(5, $resPage2->json('data'));

        // 3. Ambil halaman 3 (halaman terakhir, sisa 2 item)
        $resPage3 = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?per_page=5&page=3');

        $resPage3->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.has_more', false);

        $this->assertCount(2, $resPage3->json('data'));
    }

    public function test_filter_notifikasi_kategori_dan_alias(): void
    {
        // 1. Tagihan pembayaran
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan Sewa Masuk',
            'pesan'       => 'Segera lakukan pelunasan.',
        ]);

        // 2. Info kamar & fasilitas
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Perbaikan Fasilitas WiFi',
            'pesan'       => 'Jaringan WiFi sedang dalam maintenance.',
        ]);

        // 3. Laporan keluhan
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::LAPORAN_KELUHAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DALAM_PENGERJAAN->value,
            'label_badge' => 'DALAM PENGERJAAN',
            'judul'       => 'Keluhan AC Sedang Dikerjakan',
            'pesan'       => 'Teknisi sedang menuju kamar.',
        ]);

        // 4. Promo komunitas
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::PROMO_KOMUNITAS->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PROGRAM_EKSKLUSIF->value,
            'label_badge' => 'PROMO SPESIAL',
            'judul'       => 'Promo Potongan Sewa 10%',
            'pesan'       => 'Gunakan kode HUNISANTAI.',
        ]);

        // Filter tagihan_pembayaran dan alias 'tagihan' / 'pembayaran'
        $resTagihan = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=tagihan');
        $resTagihan->assertStatus(200)->assertJsonPath('data.0.judul', 'Tagihan Sewa Masuk');

        $resBayar = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=pembayaran');
        $resBayar->assertStatus(200)->assertJsonPath('data.0.judul', 'Tagihan Sewa Masuk');

        // Filter info kamar & fasilitas dan alias 'info' / 'fasilitas'
        $resInfo = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=info_kamar');
        $resInfo->assertStatus(200)->assertJsonPath('data.0.judul', 'Perbaikan Fasilitas WiFi');

        $resFasilitas = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=fasilitas');
        $resFasilitas->assertStatus(200)->assertJsonPath('data.0.judul', 'Perbaikan Fasilitas WiFi');

        // Filter laporan keluhan dan alias 'laporan' / 'keluhan'
        $resLaporan = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=laporan');
        $resLaporan->assertStatus(200)->assertJsonPath('data.0.judul', 'Keluhan AC Sedang Dikerjakan');

        // Filter promo komunitas dan alias 'promo'
        $resPromo = $this->actingAs($this->penghuni)->getJson('/api/tenant/notifications?kategori=promo');
        $resPromo->assertStatus(200)->assertJsonPath('data.0.judul', 'Promo Potongan Sewa 10%');
    }

    public function test_filter_notifikasi_rentang_waktu_30_hari(): void
    {
        // Notifikasi dalam 30 hari (dibuat 10 hari lalu)
        $notifBaru = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::INFO_UMUM->value,
            'label_badge' => 'INFO PENTING',
            'judul'       => 'Notifikasi Dalam 30 Hari',
            'pesan'       => 'Pemberitahuan aktif.',
        ]);
        $notifBaru->created_at = now()->subDays(10);
        $notifBaru->save();

        // Notifikasi lampau lebih dari 30 hari (dibuat 45 hari lalu)
        $notifLama = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::INFO_UMUM->value,
            'label_badge' => 'INFO PENTING',
            'judul'       => 'Notifikasi Lampau',
            'pesan'       => 'Pemberitahuan lama.',
        ]);
        $notifLama->created_at = now()->subDays(45);
        $notifLama->save();

        // Query dengan rentang_waktu = 30_hari
        $resRentang = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?rentang_waktu=30_hari');

        $resRentang->assertStatus(200);
        $this->assertCount(1, $resRentang->json('data'));
        $this->assertEquals('Notifikasi Dalam 30 Hari', $resRentang->json('data.0.judul'));

        // Query dengan alias waktu = 30hari
        $resAlias = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?waktu=30hari');

        $resAlias->assertStatus(200);
        $this->assertCount(1, $resAlias->json('data'));
    }

    public function test_filter_notifikasi_pencarian_search_dan_q(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Pemberitahuan Kerja Bakti Bersama',
            'pesan'       => 'Akan diadakan kerja bakti di lingkungan kos.',
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::PENGUMUMAN_KOS->value,
            'label_badge' => 'PENGUMUMAN KOS',
            'judul'       => 'Pembersihan Toren Air',
            'pesan'       => 'Pasokan air dimatikan sementara.',
        ]);

        // Search via parameter 'search'
        $resSearch = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?search=Bakti');

        $resSearch->assertStatus(200);
        $this->assertCount(1, $resSearch->json('data'));
        $this->assertEquals('Pemberitahuan Kerja Bakti Bersama', $resSearch->json('data.0.judul'));

        // Search via alias 'q'
        $resQ = $this->actingAs($this->penghuni)
            ->getJson('/api/tenant/notifications?q=Toren');

        $resQ->assertStatus(200);
        $this->assertCount(1, $resQ->json('data'));
        $this->assertEquals('Pembersihan Toren Air', $resQ->json('data.0.judul'));
    }

    public function test_tandai_semua_notifikasi_sudah_dibaca(): void
    {
        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Tagihan 1',
            'pesan'       => 'Pesan tagihan 1',
            'dibaca_pada' => null,
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::INFO_KAMAR->value,
            'tipe_badge'  => TipeBadgeNotifikasi::INFO_UMUM->value,
            'label_badge' => 'INFO PENTING',
            'judul'       => 'Info 2',
            'pesan'       => 'Pesan info 2',
            'dibaca_pada' => null,
        ]);

        $this->assertEquals(2, Notifikasi::where('user_id', $this->penghuni->id)->whereNull('dibaca_pada')->count());

        // POST mark-all-as-read
        $response = $this->actingAs($this->penghuni)
            ->postJson('/api/tenant/notifications/mark-all-as-read');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_dibaca', 2);

        $this->assertEquals(0, Notifikasi::where('user_id', $this->penghuni->id)->whereNull('dibaca_pada')->count());

        // PATCH mark-all-as-read juga berfungsi
        $patchResponse = $this->actingAs($this->penghuni)
            ->patchJson('/api/tenant/notifications/mark-all-as-read');

        $patchResponse->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_kategori_laporan_dan_akumulasi_subkategori_sinkron_untuk_owner_dan_admin(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        Notifikasi::create([
            'user_id'         => $this->owner->id,
            'kategori'        => KategoriNotifikasi::PENGHUNI->value,
            'tipe_badge'      => TipeBadgeNotifikasi::LAPORAN_BARU->value,
            'label_badge'     => 'LAPORAN BARU',
            'judul'           => 'Laporan Kerusakan Baru',
            'pesan'           => 'Pipa bocor.',
            'referensi_tipe'  => 'laporan_kerusakan',
        ]);

        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::PROPERTI->value,
            'tipe_badge'  => TipeBadgeNotifikasi::LISTING_STATUS->value,
            'label_badge' => 'TERVERIFIKASI',
            'judul'       => 'Kos Disetujui',
            'pesan'       => 'Listing kos aktif.',
        ]);

        Notifikasi::create([
            'user_id'     => $this->owner->id,
            'kategori'    => KategoriNotifikasi::KEUANGAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::DANA_MASUK->value,
            'label_badge' => 'DANA MASUK',
            'judul'       => 'Pembayaran Diterima',
            'pesan'       => 'Dana masuk.',
        ]);

        Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::BOOKING->value,
            'tipe_badge'  => TipeBadgeNotifikasi::BOOKING_DITOLAK->value,
            'label_badge' => 'DITOLAK',
            'judul'       => 'Reservasi Kos Ditolak',
            'pesan'       => 'Pengajuan ditolak.',
        ]);

        $ownerRes = $this->actingAs($this->owner)
            ->getJson('/api/owner/notifications?kategori=laporan_keluhan');

        $ownerRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.badge.label', 'LAPORAN BARU')
            ->assertJsonPath('counts_by_category.semua', 3)
            ->assertJsonPath('counts_by_category.laporan_keluhan', 1)
            ->assertJsonPath('counts_by_category.info_kamar', 1)
            ->assertJsonPath('counts_by_category.tagihan_pembayaran', 1)
            ->assertJsonPath('counts_by_category.promo_komunitas', 0);

        $adminRes = $this->actingAs($admin)
            ->getJson('/api/admin/notifications?kategori=tagihan_pembayaran');

        $adminRes->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('counts_by_category.semua', 4)
            ->assertJsonPath('counts_by_category.tagihan_pembayaran', 2)
            ->assertJsonPath('counts_by_category.info_kamar', 1)
            ->assertJsonPath('counts_by_category.laporan_keluhan', 1)
            ->assertJsonPath('counts_by_category.promo_komunitas', 0);
    }

    public function test_admin_cannot_modify_other_users_notification(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        $notif = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Milik Penghuni',
            'pesan'       => 'Tidak boleh diubah admin lain.',
        ]);

        $this->actingAs($admin)
            ->patchJson("/api/admin/notifications/{$notif->id}/mark-as-read")
            ->assertStatus(404);

        $this->assertDatabaseHas('notifikasi', [
            'id'          => $notif->id,
            'dibaca_pada' => null,
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/admin/notifications/{$notif->id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('notifikasi', ['id' => $notif->id]);
    }

    public function test_admin_mark_all_read_only_affects_own_notifications(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(RoleName::ADMIN);

        $ownNotif = Notifikasi::create([
            'user_id'     => $admin->id,
            'kategori'    => KategoriNotifikasi::VERIFIKASI->value,
            'tipe_badge'  => TipeBadgeNotifikasi::VERIFIKASI_LISTING->value,
            'label_badge' => 'VERIFIKASI KOST',
            'judul'       => 'Milik Admin',
            'pesan'       => 'Boleh ditandai dibaca.',
        ]);

        $otherNotif = Notifikasi::create([
            'user_id'     => $this->penghuni->id,
            'kategori'    => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
            'tipe_badge'  => TipeBadgeNotifikasi::JATUH_TEMPO->value,
            'label_badge' => 'JATUH TEMPO',
            'judul'       => 'Milik Penghuni',
            'pesan'       => 'Tidak boleh ditandai admin lain.',
        ]);

        $this->actingAs($admin)
            ->patchJson('/api/admin/notifications/mark-all-read')
            ->assertStatus(200);

        $this->assertNotNull($ownNotif->fresh()->dibaca_pada);
        $this->assertNull($otherNotif->fresh()->dibaca_pada);
    }
}
