<?php

namespace App\Services;

use App\Enums\KategoriNotifikasi;
use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\TipeBadgeNotifikasi;
use App\Models\Kamar;
use App\Models\Kost;
use App\Models\KostUser;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Services\Contracts\NotifikasiServiceInterface;
use App\Services\Contracts\ReservasiServiceInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ReservasiService implements ReservasiServiceInterface
{
    public function __construct(
        protected KostRepositoryInterface $kostRepository,
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected ?NotifikasiServiceInterface $notifikasiService = null
    ) {}

    public function ajukanSewa(User $tenant, string $kostId, array $data): KostUser
    {
        if ($this->kostRepository->hasActiveRentByUser($tenant->id)) {
            throw new UnprocessableEntityHttpException('Gagal menyewa kost, karena Anda sudah memiliki sewa aktif.');
        }

        $sudahAjukan = KostUser::query()
            ->where('user_id', $tenant->id)
            ->where('kost_id', $kostId)
            ->where('status', 'pending')
            ->exists();
        if ($sudahAjukan) {
            throw new UnprocessableEntityHttpException('Anda sudah memiliki pengajuan sewa yang menunggu di kos ini.');
        }

        /** @var Kost $kost */
        $kost = $this->kostRepository->findOrFail($kostId);
        if ($kost->isPenuh()) {
            throw new UnprocessableEntityHttpException('Maaf, kamar kost ini sudah penuh dan tidak dapat disewa.');
        }

        $durasiBulan = max(1, (int) $data['durasi_bulan']);
        $jumlahPenghuni = max(1, (int) ($data['jumlah_penghuni'] ?? 1));

        // Kamar dipilih oleh owner saat menyetujui reservasi. Harga di sini masih estimasi
        // berdasarkan harga dasar kost dan akan dihitung ulang saat kamar dipasang.
        $simulasi = $kost->hitungSimulasiHarga($durasiBulan, $jumlahPenghuni);

        $tanggalMasuk = Carbon::createFromFormat('d/m/Y', (string) $data['tanggal_masuk']);
        $tanggalKeluar = $tanggalMasuk->copy()->addMonthsNoOverflow($durasiBulan);

        $kostUser = DB::transaction(fn () => $this->kostRepository->createRent([
            'user_id'         => $tenant->id,
            'kost_id'         => $kost->kost_id,
            'kamar_id'        => null,
            'tanggal_masuk'   => $tanggalMasuk->format('Y-m-d'),
            'durasi_bulan'    => $durasiBulan,
            'jumlah_penghuni' => $jumlahPenghuni,
            'nama_penghuni'   => $data['nama_penghuni'] ?? null,
            'tanggal_keluar'  => $tanggalKeluar->format('Y-m-d'),
            'total_harga'     => $simulasi['total_tagihan'],
            'status'          => 'pending',
        ]));

        if ($owner = $kost->user ?? ($kost->user_id ? User::find($kost->user_id) : null)) {
            $this->kirimNotifAman($owner, [
                'kategori'        => KategoriNotifikasi::PENGHUNI->value,
                'tipe_badge'      => TipeBadgeNotifikasi::BOOKING_BARU->value,
                'label_badge'     => 'BOOKING MASUK',
                'warna_badge'     => 'purple',
                'judul'           => "Reservasi Baru: {$kost->nama_kost}",
                'pesan'           => "{$tenant->name} mengajukan reservasi sewa kost \"{$kost->nama_kost}\" selama {$kostUser->durasi_bulan} bulan. Silakan tinjau pengajuan ini.",
                'pengirim_nama'   => $tenant->name,
                'referensi_tipe'  => 'reservasi',
                'referensi_id'    => (string) $kostUser->id,
                'referensi_nomor' => (string) $kostUser->id,
                'actions'         => [
                    [
                        'label'      => 'Lihat Reservasi',
                        'tipe'       => 'primary',
                        'action_key' => 'lihat_reservasi',
                        'url'        => '/api/owner/view-reservation',
                    ],
                ],
            ]);
        }

        return $kostUser;
    }

    public function ubahStatusReservasi(User $actor, string $idOrKostId, array $data): KostUser
    {
        $kostUser = $this->kostRepository->findRentByIdOrKost($idOrKostId);
        if (!$actor->hasRole(RoleName::ADMIN->value)
            && !($actor->hasRole(RoleName::OWNER_KOS->value) && $this->kostRepository->isOwnedByUser($kostUser->kost_id, $actor->id))) {
            throw new AccessDeniedHttpException('Anda tidak memiliki izin untuk memproses reservasi kost ini.');
        }

        $statusBaru = strtolower(trim((string) $data['status']));

        $updated = DB::transaction(function () use ($kostUser, $data, $statusBaru) {
            /** @var KostUser $locked */
            $locked = $this->kostRepository->lockRentById((int) $kostUser->id);

            $statusLama = strtolower((string) $locked->status);
            $kamarLamaId = $locked->kamar_id;

            if ($statusBaru === 'disetujui' && $statusLama !== 'disetujui') {
                $sudahAdaSewaAktif = KostUser::query()
                    ->where('user_id', $locked->user_id)
                    ->where('status', 'disetujui')
                    ->whereKeyNot($locked->id)
                    ->exists();
                if ($sudahAdaSewaAktif) {
                    throw new UnprocessableEntityHttpException(
                        'Penyewa sudah memiliki sewa aktif di kos lain. Pengajuan ini tidak dapat disetujui.'
                    );
                }
            }

            $payload = [
                'status'           => $statusBaru,
                'alasan_penolakan' => $statusBaru === 'ditolak'
                    ? ($data['alasan_penolakan'] ?? null)
                    : null,
            ];

            if ($statusBaru === 'disetujui') {
                $kamarDiminta = $data['kamar_id'] ?? null;

                if ($statusLama === 'disetujui' && $kamarLamaId && $kamarDiminta && $kamarDiminta !== $kamarLamaId) {
                    throw new UnprocessableEntityHttpException(
                        'Kamar reservasi yang sudah disetujui tidak dapat diubah. Batalkan reservasi terlebih dahulu.'
                    );
                }

                // Jika reservasi sudah disetujui dan kamarnya sama, stok sudah pernah
                // dikurangi, jadi kamar itu tidak perlu lolos cek ketersediaan lagi.
                $kamar = $this->resolveKamarUntukApproval(
                    $locked,
                    $kamarDiminta,
                    $statusLama === 'disetujui' ? $kamarLamaId : null
                );

                if ($kamar) {
                    $payload['kamar_id'] = $kamar->kamar_id;
                    $payload['total_harga'] = $this->hitungTotalDenganKamar($locked, $kamar);

                    $locked->kamar_id = $kamar->kamar_id;
                    $locked->total_harga = $payload['total_harga'];
                    $locked->setRelation('kamar', $kamar);
                }

                $tagihanLama = $locked->tagihan;
                $butuhTagihanBaru = empty($locked->tagihan_id)
                    || ($tagihanLama && $tagihanLama->status === StatusTagihan::BATAL->value);

                if ($butuhTagihanBaru) {
                    $payload['tagihan_id'] = $this->buatTagihanUntukReservasi($locked)->id;
                }

                $stokBelumDikurangi = $statusLama !== 'disetujui' || empty($kamarLamaId);
                if ($kamar && $stokBelumDikurangi) {
                    $this->kurangiStokKamar($kamar->kamar_id, $locked->kost_id);
                }
            } elseif ($statusLama === 'disetujui') {
                // Reservasi yang tadinya disetujui lalu ditolak/dikembalikan ke pending:
                // lepas kembali stok kamar dan batalkan tagihan yang belum lunas.
                if ($kamarLamaId) {
                    $this->kembalikanStokKamar($kamarLamaId, $locked->kost_id);
                }

                if ($locked->tagihan && $locked->tagihan->status !== StatusTagihan::LUNAS->value) {
                    $this->tagihanRepository->update($locked->tagihan, [
                        'status' => StatusTagihan::BATAL->value,
                    ]);
                }
            }

            return $this->kostRepository->updateRentRecord($locked, $payload);
        });

        $this->kirimNotifStatusReservasiKeTenant($actor, $updated, $statusBaru);

        if ($statusBaru === 'disetujui') {
            $this->tolakPengajuanLain($actor, $updated);
        }

        return $updated;
    }

    /**
     * Saat satu pengajuan disetujui, pengajuan pending lain milik penyewa
     * otomatis ditolak agar tidak ada dua sewa aktif.
     */
    private function tolakPengajuanLain(User $actor, KostUser $approved): void
    {
        $others = KostUser::query()
            ->where('user_id', $approved->user_id)
            ->whereKeyNot($approved->id)
            ->where('status', 'pending')
            ->get();

        foreach ($others as $other) {
            $rejected = $this->kostRepository->updateRentRecord($other, [
                'status'           => 'ditolak',
                'alasan_penolakan' => 'Dibatalkan otomatis karena penyewa telah diterima di kos lain.',
            ]);
            $this->kirimNotifStatusReservasiKeTenant($actor, $rejected, 'ditolak');
        }
    }

    public function lihatReservasiOwner(User $owner, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (!empty($filters['kost_id'])) {
            /** @var Kost $kost */
            $kost = $this->kostRepository->findOrFail((string) $filters['kost_id']);
            Gate::forUser($owner)->authorize('viewOwned', $kost);
        }

        return $this->kostRepository->getReservasiByOwner($owner->id, $filters, $perPage);
    }

    public function lihatReservasiTenant(User $tenant, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->kostRepository->getReservasiByTenant($tenant->id, $filters, $perPage);
    }

    public function lihatDetailReservasiTenant(User $tenant, string $id): KostUser
    {
        return $this->kostRepository->findRentByIdForTenant($id, $tenant->id);
    }

    protected function resolveKamarUntukApproval(
        KostUser $kostUser,
        ?string $kamarId,
        ?string $kamarSudahTerpasangId = null
    ): ?Kamar {
        $kamarId = $kamarId ?: $kostUser->kamar_id;

        if (empty($kamarId)) {
            $punyaKamar = Kamar::query()->where('kost_id', $kostUser->kost_id)->exists();

            if ($punyaKamar) {
                throw new UnprocessableEntityHttpException(
                    'Pilih kamar terlebih dahulu sebelum menyetujui reservasi.'
                );
            }

            return null;
        }

        /** @var Kamar|null $kamar */
        $kamar = Kamar::query()
            ->where('kamar_id', $kamarId)
            ->where('kost_id', $kostUser->kost_id)
            ->lockForUpdate()
            ->first();

        if (!$kamar) {
            throw new UnprocessableEntityHttpException('Kamar tidak ditemukan pada kost ini.');
        }

        $sudahTerpasang = $kamarSudahTerpasangId && $kamar->kamar_id === $kamarSudahTerpasangId;

        if (!$sudahTerpasang
            && (strtolower(trim((string) $kamar->status_kamar)) !== 'tersedia' || (int) $kamar->sisa_unit <= 0)) {
            throw new UnprocessableEntityHttpException('Kamar yang dipilih sedang tidak tersedia.');
        }

        return $kamar;
    }

    protected function hitungTotalDenganKamar(KostUser $kostUser, Kamar $kamar): int
    {
        $durasi = max(1, (int) ($kostUser->durasi_bulan ?? 1));
        $penghuni = max(1, (int) ($kostUser->jumlah_penghuni ?? 1));

        return (int) ($kamar->hitungSimulasiHarga($durasi, $penghuni)['total_tagihan'] ?? 0);
    }

    protected function buatTagihanUntukReservasi(KostUser $kostUser): TagihanSewa
    {
        $kost = $kostUser->kost;
        $kamar = $kostUser->kamar;
        $durasi = max(1, (int) ($kostUser->durasi_bulan ?? 1));
        $penghuni = max(1, (int) ($kostUser->jumlah_penghuni ?? 1));

        $simulasi = $kamar
            ? $kamar->hitungSimulasiHarga($durasi, $penghuni)
            : ($kost ? $kost->hitungSimulasiHarga($durasi, $penghuni) : null);

        $totalTagihan = (int) ($kostUser->total_harga ?: ($simulasi['total_tagihan'] ?? 0));

        /** @var TagihanSewa */
        return $this->tagihanRepository->create([
            'user_id'                   => $kostUser->user_id,
            'kost_id'                   => $kostUser->kost_id,
            'kamar_id'                  => $kostUser->kamar_id,
            'kamar_nomor'               => $kamar ? ($kamar->nomor_kamar ?: $kamar->nama_kamar) : 'Kamar Kost',
            'periode_sewa_mulai'        => $kostUser->tanggal_masuk ?: now()->toDateString(),
            'periode_sewa_selesai'      => $kostUser->tanggal_keluar ?: now()->addMonthsNoOverflow($durasi)->toDateString(),
            'jatuh_tempo'               => now()->addDays(3)->endOfDay(),
            'biaya_sewa'                => (int) ($simulasi['rincian']['subtotal_sewa_asli'] ?? $totalTagihan),
            'biaya_listrik_air'         => (int) ($simulasi['rincian']['subtotal_listrik_air'] ?? 0),
            'biaya_kebersihan_keamanan' => (int) ($simulasi['rincian']['subtotal_kebersihan'] ?? 0),
            'diskon'                    => (int) ($simulasi['rincian']['total_diskon'] ?? 0),
            'total_tagihan'             => $totalTagihan,
            'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
            'catatan'                   => "Tagihan sewa untuk reservasi {$kost?->nama_kost}.",
        ]);
    }

    protected function kurangiStokKamar(string $kamarId, string $kostId): void
    {
        /** @var Kamar|null $kamar */
        $kamar = Kamar::query()->where('kamar_id', $kamarId)->lockForUpdate()->first();
        if (!$kamar || (int) $kamar->sisa_unit <= 0) {
            throw new UnprocessableEntityHttpException(
                'Kamar yang dipilih sudah penuh. Silakan pilih kamar lain.'
            );
        }

        $sisaBaru = (int) $kamar->sisa_unit - 1;
        $kamar->update([
            'sisa_unit'    => $sisaBaru,
            'status_kamar' => $sisaBaru === 0 ? 'terisi' : 'tersedia',
        ]);

        $this->kostRepository->syncSummaryFromKamars($kostId);
    }

    protected function kembalikanStokKamar(string $kamarId, string $kostId): void
    {
        /** @var Kamar|null $kamar */
        $kamar = Kamar::query()->where('kamar_id', $kamarId)->lockForUpdate()->first();
        if (!$kamar) {
            return;
        }

        $sisaBaru = (int) $kamar->sisa_unit + 1;
        $jumlahUnit = (int) ($kamar->jumlah_unit ?? 0);
        if ($jumlahUnit > 0) {
            $sisaBaru = min($jumlahUnit, $sisaBaru);
        }

        $kamar->update([
            'sisa_unit'    => $sisaBaru,
            'status_kamar' => $sisaBaru > 0 ? 'tersedia' : $kamar->status_kamar,
        ]);

        $this->kostRepository->syncSummaryFromKamars($kostId);
    }

    protected function kirimNotifStatusReservasiKeTenant(User $actor, KostUser $kostUser, string $statusBaru): void
    {
        $tenant = $kostUser->user ?? User::find($kostUser->user_id);
        if (!$tenant) {
            return;
        }

        $reservationUrl = "/api/tenant/reservations/{$kostUser->id}";

        if ($statusBaru === 'disetujui' && $kostUser->tagihan) {
            $tagihan = $kostUser->tagihan;
            $checkoutUrl = "/api/tenant/invoices/{$tagihan->id}/checkout";
            $invoiceUrl = "/api/tenant/invoices/{$tagihan->id}";
            $nominal = number_format($tagihan->total_tagihan, 0, ',', '.');
            $this->kirimNotifAman($tenant, [
                'kategori'        => KategoriNotifikasi::TAGIHAN_PEMBAYARAN->value,
                'tipe_badge'      => TipeBadgeNotifikasi::BOOKING_DISETUJUI->value,
                'label_badge'     => 'SEGERA BAYAR',
                'warna_badge'     => 'warning',
                'judul'           => 'Reservasi Disetujui - Segera Lakukan Pembayaran',
                'pesan'           => "Pengajuan sewa kos \"{$kostUser->kost?->nama_kost}\" telah disetujui. Segera lakukan pembayaran sebesar Rp {$nominal} ({$tagihan->nomor_tagihan}). Klik untuk masuk ke pembayarannya.",
                'pengirim_nama'   => $actor->name ?? 'Pemilik Kos',
                'referensi_tipe'  => 'tagihan_sewa',
                'referensi_id'    => $tagihan->id,
                'referensi_nomor' => $tagihan->nomor_tagihan,
                'data_tambahan'   => [
                    'kost_user_id'    => $kostUser->id,
                    'kost_id'         => $kostUser->kost_id,
                    'kamar_id'        => $kostUser->kamar_id,
                    'tagihan_id'      => $tagihan->id,
                    'checkout_url'    => $checkoutUrl,
                    'invoice_url'     => $invoiceUrl,
                    'reservation_url' => $reservationUrl,
                ],
                'actions'         => [
                    ['label' => 'Segera Lakukan Pembayaran', 'tipe' => 'primary', 'action_key' => 'bayar_sekarang', 'url' => $checkoutUrl],
                    ['label' => 'Lihat Reservasi', 'tipe' => 'secondary', 'action_key' => 'lihat_reservasi', 'url' => $reservationUrl],
                    ['label' => 'Lihat Rincian Tagihan', 'tipe' => 'link', 'action_key' => 'lihat_tagihan', 'url' => $invoiceUrl],
                ],
            ]);
        } elseif ($statusBaru === 'ditolak') {
            $alasan = $kostUser->alasan_penolakan ?: 'Tidak ada catatan tambahan.';
            $this->kirimNotifAman($tenant, [
                'kategori'        => KategoriNotifikasi::BOOKING->value,
                'tipe_badge'      => TipeBadgeNotifikasi::BOOKING_DITOLAK->value,
                'label_badge'     => 'DITOLAK',
                'warna_badge'     => 'danger',
                'judul'           => "Reservasi Kos Ditolak: {$kostUser->kost?->nama_kost}",
                'pesan'           => "Maaf, pengajuan sewa kos Anda ditolak. Alasan: {$alasan}",
                'pengirim_nama'   => $actor->name ?? 'Pemilik Kos',
                'referensi_tipe'  => 'reservasi',
                'referensi_id'    => (string) $kostUser->id,
                'referensi_nomor' => (string) $kostUser->id,
                'data_tambahan'   => [
                    'kost_user_id'    => $kostUser->id,
                    'kost_id'         => $kostUser->kost_id,
                    'reservation_url' => $reservationUrl,
                ],
                'actions'         => [
                    ['label' => 'Lihat Reservasi', 'tipe' => 'link', 'action_key' => 'lihat_reservasi', 'url' => $reservationUrl],
                ],
            ]);
        }
    }

    protected function kirimNotifAman(User $recipient, array $payload): void
    {
        try {
            ($this->notifikasiService ?? app(NotifikasiServiceInterface::class))->kirimNotifikasi($recipient, $payload);
        } catch (\Throwable) {
        }
    }
}
