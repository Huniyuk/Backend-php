<?php

namespace App\Repositories;

use App\Enums\StatusTagihan;
use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use App\Repositories\Interfaces\TagihanSewaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class TagihanSewaRepository extends BaseRepository implements TagihanSewaRepositoryInterface
{
    public function __construct(
        TagihanSewa $model,
        protected TransaksiPembayaran $transaksiModel
    ) {
        parent::__construct($model);
    }

    public function getTagihanAktifByUser(string $userId): ?TagihanSewa
    {
        return $this->model->newQuery()
            ->with(['kost', 'kamar', 'user', 'transaksiTerbaru'])
            ->where('user_id', $userId)
            ->whereIn('status', [
                StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                StatusTagihan::SEDANG_DIPROSES->value,
            ])
            ->latest('jatuh_tempo')
            ->first();
    }

    public function findById(string $id, array $relations = ['kost', 'kamar', 'user', 'transaksi']): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function findByNomorTagihan(string $nomorTagihan): ?TagihanSewa
    {
        return $this->model->newQuery()
            ->with(['kost', 'user', 'transaksi'])
            ->where('nomor_tagihan', $nomorTagihan)
            ->first();
    }

    public function findByInvoice(string $nomorInvoice): ?TagihanSewa
    {
        return $this->model->newQuery()
            ->with(['kost', 'user', 'transaksi'])
            ->where('nomor_invoice', $nomorInvoice)
            ->first();
    }

    public function getRiwayatByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['kost', 'user', 'transaksiTerbaru'])
            ->where('user_id', $userId);

        return $this->paginateRiwayat($query, $filters, $perPage);
    }

    public function getStatistikByUser(string $userId): array
    {
        $lunasQuery = $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('status', StatusTagihan::LUNAS->value);

        return $this->computeRiwayatStatistik($lunasQuery);
    }

    public function getRiwayatByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->with(['kost', 'user', 'transaksiTerbaru'])
            ->whereHas('kost', fn (Builder $q) => $q->where('user_id', $ownerId));

        return $this->paginateRiwayat($query, $filters, $perPage);
    }

    public function getStatistikByOwner(string $ownerId): array
    {
        $lunasQuery = $this->model->newQuery()
            ->whereHas('kost', fn (Builder $q) => $q->where('user_id', $ownerId))
            ->where('status', StatusTagihan::LUNAS->value);

        return $this->computeRiwayatStatistik($lunasQuery);
    }

    protected function paginateRiwayat(Builder $query, array $filters, int $perPage): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', StatusTagihan::LUNAS->value);
        }

        if (!empty($filters['tahun'])) {
            $tahun = (int) $filters['tahun'];
            $query->where(function (Builder $q) use ($tahun) {
                $q->whereYear('tanggal_bayar', $tahun)
                    ->orWhereYear('periode_sewa_mulai', $tahun);
            });
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('nomor_invoice', 'like', "%{$search}%")
                    ->orWhere('nomor_tagihan', 'like', "%{$search}%")
                    ->orWhere('kamar_nomor', 'like', "%{$search}%");
            });
        }

        return $query->latest('tanggal_bayar')->latest('created_at')->paginate($perPage);
    }

    protected function computeRiwayatStatistik(Builder $lunasQuery): array
    {
        $totalAkumulasi = (int) (clone $lunasQuery)->sum('total_tagihan');
        $totalKuitansi = (clone $lunasQuery)->count();
        $rataRataBulanan = $totalKuitansi > 0 ? (int) round($totalAkumulasi / $totalKuitansi) : 0;

        return [
            'total_akumulasi'   => $totalAkumulasi,
            'total_kuitansi'    => $totalKuitansi,
            'rata_rata_bulanan' => $rataRataBulanan,
        ];
    }

    public function update(string|Model $target, array $data): Model
    {
        $tagihan = $target instanceof Model ? $target : $this->findOrFail($target);
        $tagihan->update($data);

        return $tagihan->fresh(['kost.user', 'kamar', 'user', 'transaksiTerbaru']);
    }

    public function createTransaksi(array $data): TransaksiPembayaran
    {
        return $this->transaksiModel->newQuery()->create($data);
    }

    public function findTransaksiByOrderId(string $orderId): ?TransaksiPembayaran
    {
        return $this->transaksiModel->newQuery()
            ->with('tagihan.kost.user', 'tagihan.user')
            ->where('order_id', $orderId)
            ->first();
    }

    public function findTransaksiByOrderIdForUpdate(string $orderId): ?TransaksiPembayaran
    {
        return $this->transaksiModel->newQuery()
            ->with('tagihan.kost.user', 'tagihan.user')
            ->where('order_id', $orderId)
            ->lockForUpdate()
            ->first();
    }

    public function updateTransaksi(string $id, array $data): TransaksiPembayaran
    {
        $transaksi = $this->transaksiModel->newQuery()->findOrFail($id);
        $transaksi->update($data);

        return $transaksi->fresh('tagihan');
    }

    public function getTagihanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);
        $query = $this->model->newQuery()
            ->with(['user', 'kost', 'kamar', 'transaksiTerbaru'])
            ->whereHas('kost', fn (Builder $q) => $q->where('user_id', $ownerId));

        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('nomor_tagihan', 'like', "%{$search}%")
                    ->orWhere('nomor_invoice', 'like', "%{$search}%")
                    ->orWhere('kamar_nomor', 'like', "%{$search}%");
            });
        }

        return $query->latest('jatuh_tempo')->paginate($perPage);
    }

    public function getTagihanPerluPerpanjangan(int $daysAhead = 7): Collection
    {
        return $this->model->newQuery()
            ->with(['kost', 'user'])
            ->where('status', StatusTagihan::LUNAS->value)
            ->whereDate('periode_sewa_selesai', '<=', now()->addDays($daysAhead)->toDateString())
            ->whereDate('periode_sewa_selesai', '>=', now()->subDays(14)->toDateString())
            ->orderBy('periode_sewa_selesai', 'desc')
            ->get();
    }

    public function existsTagihanBerikutnya(string $userId, string $kostId, string $kamarNomor, mixed $periodeMulai): bool
    {
        return $this->model->newQuery()
            ->where('user_id', $userId)
            ->where('kost_id', $kostId)
            ->where('kamar_nomor', $kamarNomor)
            ->whereDate('periode_sewa_mulai', '>=', $periodeMulai)
            ->whereNotIn('status', [StatusTagihan::BATAL->value])
            ->exists();
    }

    public function getUnpaidBillsNeedingDailyWaReminder(): Collection
    {
        return $this->model->newQuery()
            ->with(['user', 'kost.user'])
            ->where('status', StatusTagihan::MENUNGGU_PEMBAYARAN->value)
            ->where(function (Builder $q) {
                $q->whereNull('wa_terkirim_pada')
                    ->orWhere('wa_terkirim_pada', '<', now()->startOfDay());
            })
            ->get();
    }
}
