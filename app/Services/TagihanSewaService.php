<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\StatusTagihan;
use App\Enums\StatusTransaksi;
use App\Events\TagihanSewaCreated;
use App\Models\TagihanSewa;
use App\Models\User;
use App\Repositories\Interfaces\KostRepositoryInterface;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use App\Services\Contracts\PaymentGatewayServiceInterface;
use App\Services\Contracts\PembayaranWebhookServiceInterface;
use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class TagihanSewaService implements TagihanSewaServiceInterface
{
    public function __construct(
        protected TagihanSewaRepositoryInterface $tagihanRepository,
        protected KostRepositoryInterface $kostRepository,
        protected PaymentGatewayServiceInterface $paymentGateway,
        protected PembayaranWebhookServiceInterface $webhookService
    ) {}

    public function getTagihanAktif(User $user): ?TagihanSewa
    {
        return $this->tagihanRepository->getTagihanAktifByUser($user->id);
    }

    public function getDetailTagihan(string $id, User $currentUser): TagihanSewa
    {
        $tagihan = $this->findTagihanOrFail($id);
        Gate::forUser($currentUser)->authorize('view', $tagihan);

        return $tagihan;
    }

    public function checkout(string $id, User $user, string $metode): array
    {
        return DB::transaction(function () use ($id, $user, $metode) {
            /** @var TagihanSewa|null $tagihan */
            $tagihan = $this->tagihanRepository->findForUpdate($id, ['kost', 'user']);

            if (!$tagihan) {
                throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
            }

            Gate::forUser($user)->authorize('checkout', $tagihan);

            if ($tagihan->status === StatusTagihan::LUNAS->value) {
                throw new UnprocessableEntityHttpException('Tagihan ini sudah lunas.');
            }

            $chargeData = $this->paymentGateway->createCharge($tagihan, $metode);

            $transaksi = $this->tagihanRepository->createTransaksi([
                'tagihan_id'        => $tagihan->id,
                'order_id'          => $chargeData['order_id'],
                'metode_pembayaran' => $chargeData['metode_pembayaran'],
                'tipe_pembayaran'   => $chargeData['tipe_pembayaran'],
                'nomor_va'          => $chargeData['nomor_va'],
                'bank'              => $chargeData['bank'],
                'qr_code_url'       => $chargeData['qr_code_url'],
                'deeplink_url'      => $chargeData['deeplink_url'],
                'nominal'           => $tagihan->total_tagihan,
                'status_transaksi'  => StatusTransaksi::PENDING->value,
                'waktu_kadaluarsa'  => $chargeData['waktu_kadaluarsa'],
                'payload_gateway'   => $chargeData['raw_response'],
            ]);

            $updatedTagihan = $this->tagihanRepository->update($tagihan, [
                'status' => StatusTagihan::SEDANG_DIPROSES->value,
            ]);

            return [
                'tagihan'   => $updatedTagihan,
                'transaksi' => $transaksi,
            ];
        });
    }

    public function cekStatusPembayaran(string $id, User $user): TagihanSewa
    {
        $tagihan = $this->getDetailTagihan($id, $user);

        return $this->sinkronkanStatusPembayaran($tagihan);
    }

    /**
     * Bila notifikasi webhook Midtrans tidak sampai (mis. backend lokal di
     * balik ngrok yang berubah), status transaksi disamakan langsung dengan
     * gateway saat pengguna menekan "Cek Status Bayar".
     */
    private function sinkronkanStatusPembayaran(TagihanSewa $tagihan): TagihanSewa
    {
        $statusPending = [
            StatusTagihan::SEDANG_DIPROSES->value,
            StatusTagihan::MENUNGGU_PEMBAYARAN->value,
        ];
        if (!in_array($tagihan->status, $statusPending, true)) {
            return $tagihan;
        }

        $transaksi = $tagihan->transaksiTerbaru;
        if (!$transaksi || empty($transaksi->order_id)) {
            return $tagihan;
        }
        if ($transaksi->status_transaksi !== StatusTransaksi::PENDING->value) {
            return $tagihan;
        }

        $payload = $this->paymentGateway->getTransactionStatus($transaksi->order_id);
        if (!$payload) {
            return $tagihan;
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        if (!in_array($transactionStatus, ['settlement', 'capture', 'expire', 'cancel', 'deny'], true)) {
            return $tagihan;
        }

        $this->webhookService->handle($payload);

        return $tagihan->fresh(['kost', 'kamar', 'user', 'transaksiTerbaru']) ?? $tagihan;
    }

    public function getRiwayat(User $user, array $filters = [], int $perPage = 10): array
    {
        if ($user->hasRole(RoleName::OWNER_KOS->value)) {
            return [
                'statistik' => $this->tagihanRepository->getStatistikByOwner($user->id),
                'riwayat'   => $this->tagihanRepository->getRiwayatByOwner($user->id, $filters, $perPage),
            ];
        }

        return [
            'statistik' => $this->tagihanRepository->getStatistikByUser($user->id),
            'riwayat'   => $this->tagihanRepository->getRiwayatByUser($user->id, $filters, $perPage),
        ];
    }

    public function toggleAutoDebit(string $id, User $user, bool $status): TagihanSewa
    {
        $tagihan = $this->findTagihanOrFail($id);
        Gate::forUser($user)->authorize('toggleAutoDebit', $tagihan);

        /** @var TagihanSewa */
        return $this->tagihanRepository->update($tagihan, [
            'auto_debit' => $status,
        ]);
    }

    public function handleWebhook(array $payload): array
    {
        return $this->webhookService->handle($payload);
    }

    public function buatTagihan(User $owner, array $data): TagihanSewa
    {
        $kostId = $data['kost_id'];

        if (!$owner->hasRole(RoleName::ADMIN->value) && !$this->kostRepository->isOwnedByUser($kostId, $owner->id)) {
            throw new AccessDeniedHttpException('Anda bukan pemilik dari kost ini.');
        }

        if (!empty($data['kamar_id'])) {
            $kost = $this->kostRepository->findOrFail($kostId);
            $kamar = $kost->kamars()->where('kamar_id', $data['kamar_id'])->first();

            if (!$kamar) {
                throw new UnprocessableEntityHttpException('Kamar yang dipilih tidak dimiliki oleh kost ini.');
            }

            $data['kamar_nomor'] ??= $kamar->nomor_kamar ?: $kamar->nama_kamar;

            if (!isset($data['biaya_sewa'])) {
                $ringkasan = $kamar->hitungHargaSewaPerBulan();
                $data['biaya_sewa'] = $ringkasan['sewa_per_bulan'];
                $data['biaya_listrik_air'] ??= $kamar->biaya_listrik_air;
                $data['biaya_kebersihan_keamanan'] ??= $kamar->biaya_kebersihan_keamanan;
                $data['diskon'] ??= $ringkasan['hemat_per_bulan'];
            }
        }

        $subtotal = ($data['biaya_sewa'] ?? 0)
            + ($data['biaya_listrik_air'] ?? 0)
            + ($data['biaya_kebersihan_keamanan'] ?? 0);
        $diskon = $data['diskon'] ?? 0;

        $data['total_tagihan'] = max(0, $subtotal - $diskon);
        $data['status'] = StatusTagihan::MENUNGGU_PEMBAYARAN->value;

        /** @var TagihanSewa $tagihan */
        $tagihan = DB::transaction(fn () => $this->tagihanRepository->create($data));
        $tagihan->load(['kost.user', 'kamar', 'user']);

        TagihanSewaCreated::dispatch($tagihan, $owner);

        return $tagihan;
    }

    public function getTagihanOwner(User $owner, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return $this->tagihanRepository->getTagihanByOwner($owner->id, $filters, $perPage);
    }

    public function generateTagihanBerkala(int $daysAhead = 7): array
    {
        $candidates = $this->tagihanRepository->getTagihanPerluPerpanjangan($daysAhead);
        $created = [];
        $processedRooms = [];

        foreach ($candidates as $tagihan) {
            $roomKey = "{$tagihan->user_id}_{$tagihan->kost_id}_{$tagihan->kamar_nomor}";
            if (isset($processedRooms[$roomKey])) {
                continue;
            }
            $processedRooms[$roomKey] = true;

            $nextPeriodeMulai = $tagihan->periode_sewa_selesai->copy()->addDay();

            if ($this->tagihanRepository->existsTagihanBerikutnya(
                $tagihan->user_id,
                $tagihan->kost_id,
                $tagihan->kamar_nomor,
                $nextPeriodeMulai
            )) {
                continue;
            }

            $nextPeriodeSelesai = $nextPeriodeMulai->copy()->addMonth()->subDay();
            $jatuhTempo = $nextPeriodeMulai->copy()->setTime(23, 59, 59);
            $subtotal = $tagihan->biaya_sewa + $tagihan->biaya_listrik_air + $tagihan->biaya_kebersihan_keamanan;

            /** @var TagihanSewa $tagihanBaru */
            $tagihanBaru = DB::transaction(fn () => $this->tagihanRepository->create([
                'user_id'                   => $tagihan->user_id,
                'kost_id'                   => $tagihan->kost_id,
                'kamar_id'                  => $tagihan->kamar_id,
                'kamar_nomor'               => $tagihan->kamar_nomor,
                'periode_sewa_mulai'        => $nextPeriodeMulai->toDateString(),
                'periode_sewa_selesai'      => $nextPeriodeSelesai->toDateString(),
                'jatuh_tempo'               => $jatuhTempo,
                'biaya_sewa'                => $tagihan->biaya_sewa,
                'biaya_listrik_air'         => $tagihan->biaya_listrik_air,
                'biaya_kebersihan_keamanan' => $tagihan->biaya_kebersihan_keamanan,
                'diskon'                    => 0,
                'total_tagihan'             => max(0, $subtotal),
                'status'                    => StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                'auto_debit'                => (bool) $tagihan->auto_debit,
                'catatan'                   => 'Tagihan otomatis perpanjangan sewa ' . $nextPeriodeMulai->format('d/m/Y') . ' - ' . $nextPeriodeSelesai->format('d/m/Y'),
            ]));

            $created[] = $tagihanBaru;
        }

        return [
            'total_kandidat' => $candidates->count(),
            'total_dibuat'   => count($created),
            'data'           => $created,
        ];
    }

    private function findTagihanOrFail(string $id): TagihanSewa
    {
        /** @var TagihanSewa|null $tagihan */
        $tagihan = $this->tagihanRepository->findById($id);

        if (!$tagihan) {
            throw new NotFoundHttpException('Tagihan sewa tidak ditemukan.');
        }

        return $tagihan;
    }
}
