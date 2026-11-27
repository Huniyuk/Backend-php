<?php

namespace App\Services;

use App\Enums\StatusTagihan;
use App\Models\KostUser;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Interfaces\LaporanKerusakanRepositoryInterface;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
use App\Services\Contracts\TenantDashboardServiceInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class TenantDashboardService implements TenantDashboardServiceInterface
{
    public function __construct(
        protected TagihanSewaServiceInterface $tagihanService,
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected LaporanKerusakanRepositoryInterface $laporanRepository
    ) {}

    public function getDashboardSummary(User $tenant): array
    {
        $activeRent = KostUser::query()
            ->with(['kost', 'kamar'])
            ->where('user_id', $tenant->id)
            ->where('status', 'disetujui')
            ->latest()
            ->first();

        $pendingRent = $activeRent ? null : KostUser::query()
            ->with(['kost', 'kamar'])
            ->where('user_id', $tenant->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        $tagihanAktif = $this->tagihanService->getTagihanAktif($tenant);
        $counters = $this->laporanRepository->getCountersByUser($tenant->id);
        $recentLaporan = $this->laporanRepository->getRecentByUser($tenant->id, 1)->first();

        return [
            'status_kamar'       => $this->buildStatusKamar($activeRent, $pendingRent),
            'sisa_masa_sewa'     => $this->buildSisaMasaSewa($activeRent),
            'tagihan_bulan_ini'  => $this->buildTagihanBulanIni($tagihanAktif),
            'tiket_layanan_aktif' => [
                'sedang_diproses' => $counters['sedang_diproses'],
                'menunggu'        => $counters['menunggu'],
                'selesai'         => $counters['selesai'],
                'total_aktif'     => $counters['sedang_diproses'] + $counters['menunggu'],
                'laporan_terbaru' => $recentLaporan,
            ],
        ];
    }

    public function perpanjangSewa(User $tenant, array $data): array
    {
        $activeRent = KostUser::query()
            ->with(['kost', 'kamar'])
            ->where('user_id', $tenant->id)
            ->where('status', 'disetujui')
            ->latest()
            ->first();

        if (! $activeRent) {
            throw new AccessDeniedHttpException('Anda belum memiliki sewa kos aktif untuk diperpanjang.');
        }

        $durasiBulan = max(1, (int) $data['durasi_bulan']);
        $jumlahPenghuni = max(1, (int) ($data['jumlah_penghuni'] ?? $activeRent->jumlah_penghuni ?? 1));

        $kost = $activeRent->kost;
        $kamar = $activeRent->kamar;

        $simulasi = $kamar
            ? $kamar->hitungSimulasiHarga($durasiBulan, $jumlahPenghuni)
            : $kost->hitungSimulasiHarga($durasiBulan, $jumlahPenghuni);

        $periodeMulai = $activeRent->tanggal_keluar
            ? Carbon::parse($activeRent->tanggal_keluar)->startOfDay()
            : now()->startOfDay();
        $periodeSelesai = $periodeMulai->copy()->addMonthsNoOverflow($durasiBulan);

        return DB::transaction(function () use (
            $activeRent,
            $kost,
            $kamar,
            $durasiBulan,
            $simulasi,
            $periodeMulai,
            $periodeSelesai
        ): array {
            $totalTagihan = (int) ($simulasi['total_tagihan'] ?? 0);

            /** @var TagihanSewa $tagihan */
            $tagihan = $this->tagihanRepository->create([
                'user_id'                   => $activeRent->user_id,
                'kost_id'                   => $activeRent->kost_id,
                'kamar_id'                  => $activeRent->kamar_id,
                'kamar_nomor'               => $kamar ? ($kamar->nomor_kamar ?: $kamar->nama_kamar) : 'Kamar Kost',
                'periode_sewa_mulai'        => $periodeMulai->toDateString(),
                'periode_sewa_selesai'      => $periodeSelesai->toDateString(),
                'jatuh_tempo'               => now()->addDays(3)->endOfDay(),
                'biaya_sewa'                => (int) ($simulasi['rincian']['subtotal_sewa_asli'] ?? $totalTagihan),
                'biaya_listrik_air'         => (int) ($simulasi['rincian']['subtotal_listrik_air'] ?? 0),
                'biaya_kebersihan_keamanan' => (int) ($simulasi['rincian']['subtotal_kebersihan'] ?? 0),
                'diskon'                    => (int) ($simulasi['rincian']['total_diskon'] ?? 0),
                'total_tagihan'             => $totalTagihan,
                'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                'catatan'                   => "Perpanjangan sewa {$durasiBulan} bulan ({$kost?->nama_kost}).",
            ]);

            $activeRent->update([
                'tanggal_keluar' => $periodeSelesai->toDateString(),
                'durasi_bulan'   => (int) ($activeRent->durasi_bulan ?? 0) + $durasiBulan,
                'total_harga'    => (int) ($activeRent->total_harga ?? 0) + $totalTagihan,
                'tagihan_id'     => $tagihan->id,
            ]);

            return [
                'sewa'    => $activeRent->fresh(['user', 'kost', 'kamar', 'tagihan']),
                'tagihan' => $tagihan->fresh(['kost', 'kamar', 'user']),
            ];
        });
    }

    protected function buildStatusKamar(?KostUser $activeRent, ?KostUser $pendingRent): array
    {
        if (! $activeRent) {
            return [
                'aktif'            => false,
                'status_label'     => $pendingRent ? 'Menunggu Persetujuan Pemilik' : 'Belum Ada Kamar Aktif',
                'badge'            => $pendingRent ? 'Pending' : 'Belum Menyewa',
                'kost_id'          => $pendingRent?->kost_id,
                'nama_kost'        => $pendingRent?->kost?->nama_kost,
                'kamar_id'         => $pendingRent?->kamar_id,
                'nama_kamar'       => $pendingRent?->kamar?->nama_kamar,
                'nomor_kamar'      => $pendingRent?->kamar?->nomor_kamar,
                'lantai'           => $pendingRent?->kamar?->lantai,
                'tipe_kamar'       => $pendingRent?->kamar?->tipe_kamar,
                'ringkasan_lokasi' => null,
            ];
        }

        $kost = $activeRent->kost;
        $kamar = $activeRent->kamar;

        $lokasiParts = array_filter([
            $kost?->nama_kost,
            $kamar?->lantai ? "Lt. {$kamar->lantai}" : null,
            $kamar?->nomor_kamar ? "No. {$kamar->nomor_kamar}" : $kamar?->nama_kamar,
        ]);

        return [
            'aktif'            => true,
            'status_label'     => 'Aktif Terverifikasi',
            'badge'            => 'Aktif',
            'kost_id'          => $activeRent->kost_id,
            'nama_kost'        => $kost?->nama_kost,
            'kamar_id'         => $activeRent->kamar_id,
            'nama_kamar'       => $kamar?->nama_kamar,
            'nomor_kamar'      => $kamar?->nomor_kamar,
            'lantai'           => $kamar?->lantai,
            'tipe_kamar'       => $kamar?->tipe_kamar,
            'ringkasan_lokasi' => implode(', ', $lokasiParts),
        ];
    }

    protected function buildSisaMasaSewa(?KostUser $activeRent): ?array
    {
        if (! $activeRent || ! $activeRent->tanggal_masuk || ! $activeRent->tanggal_keluar) {
            return null;
        }

        $masuk = Carbon::parse($activeRent->tanggal_masuk)->startOfDay();
        $keluar = Carbon::parse($activeRent->tanggal_keluar)->startOfDay();
        $hariIni = now()->startOfDay();

        $totalHari = max(1, (int) $masuk->diffInDays($keluar));
        $sisaHari = max(0, (int) $hariIni->diffInDays($keluar, false));
        $hariTerlewati = min($totalHari, max(0, (int) $masuk->diffInDays($hariIni, false)));
        $persentaseTerlewati = (int) min(100, max(0, round(($hariTerlewati / $totalHari) * 100)));

        $periode = $masuk->year === $keluar->year
            ? (string) $masuk->year
            : "{$masuk->year}/{$keluar->year}";

        return [
            'tanggal_masuk'        => $masuk->toDateString(),
            'tanggal_keluar'       => $keluar->toDateString(),
            'periode'              => $periode,
            'durasi_bulan'         => (int) ($activeRent->durasi_bulan ?? 1),
            'sisa_hari'            => $sisaHari,
            'total_hari'           => $totalHari,
            'hari_terlewati'       => $hariTerlewati,
            'persentase_terlewati' => $persentaseTerlewati,
            'sudah_berakhir'       => $hariIni->greaterThan($keluar),
        ];
    }

    protected function buildTagihanBulanIni(?TagihanSewa $tagihan): array
    {
        if (! $tagihan) {
            return [
                'ada_tagihan' => false,
                'tagihan'     => null,
            ];
        }

        $sisaHariJatuhTempo = $tagihan->jatuh_tempo
            ? (int) now()->startOfDay()->diffInDays($tagihan->jatuh_tempo->copy()->startOfDay(), false)
            : null;

        return [
            'ada_tagihan'            => true,
            'id'                     => $tagihan->id,
            'nomor_tagihan'          => $tagihan->nomor_tagihan,
            'total_tagihan'          => $tagihan->total_tagihan,
            'status'                 => $tagihan->status,
            'jatuh_tempo'            => $tagihan->jatuh_tempo?->toISOString(),
            'sisa_hari_jatuh_tempo'  => $sisaHariJatuhTempo,
            'catatan'                => $tagihan->catatan,
            'tagihan'                => $tagihan,
        ];
    }
}
