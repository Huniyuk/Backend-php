<?php

namespace App\Repositories\Implementasi;

use App\Enums\StatusTagihan;
use App\Models\TagihanSewa;
use App\Models\TransaksiPembayaran;
use App\Repositories\Contracts\TagihanSewaRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class TagihanSewaRepository implements TagihanSewaRepositoryInterface
{
    public function getTagihanAktifByUser(string $userId): ?TagihanSewa
    {
        return TagihanSewa::with(['kost', 'user', 'transaksiTerbaru'])
            ->where('user_id', $userId)
            ->whereIn('status', [
                StatusTagihan::MENUNGGU_PEMBAYARAN->value,
                StatusTagihan::SEDANG_DIPROSES->value,
            ])
            ->latest('jatuh_tempo')
            ->first();
    }

    public function findById(string $id): ?TagihanSewa
    {
        return TagihanSewa::with(['kost', 'user', 'transaksi'])->find($id);
    }

    public function findByNomorTagihan(string $nomorTagihan): ?TagihanSewa
    {
        return TagihanSewa::with(['kost', 'user', 'transaksi'])->where('nomor_tagihan', $nomorTagihan)->first();
    }

    public function findByInvoice(string $nomorInvoice): ?TagihanSewa
    {
        return TagihanSewa::with(['kost', 'user', 'transaksi'])->where('nomor_invoice', $nomorInvoice)->first();
    }

    public function getRiwayatByUser(string $userId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = TagihanSewa::with(['kost', 'transaksiTerbaru'])
            ->where('user_id', $userId);

        if (!empty($filters['status']) && $filters['status'] !== 'semua') {
            $query->where('status', $filters['status']);
        } else {
            // Default history shows settled/lunas invoices unless specific status requested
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

    public function getStatistikByUser(string $userId): array
    {
        $lunasQuery = TagihanSewa::where('user_id', $userId)
            ->where('status', StatusTagihan::LUNAS->value);

        $totalAkumulasi = (int) (clone $lunasQuery)->sum('total_tagihan');
        $totalKuitansi = (clone $lunasQuery)->count();
        $rataRataBulanan = $totalKuitansi > 0 ? (int) round($totalAkumulasi / $totalKuitansi) : 0;

        return [
            'total_akumulasi'   => $totalAkumulasi,
            'total_kuitansi'    => $totalKuitansi,
            'rata_rata_bulanan' => $rataRataBulanan,
        ];
    }

    public function create(array $data): TagihanSewa
    {
        return TagihanSewa::create($data);
    }

    public function update(string $id, array $data): TagihanSewa
    {
        $tagihan = TagihanSewa::findOrFail($id);
        $tagihan->update($data);

        return $tagihan->fresh(['kost', 'user', 'transaksiTerbaru']);
    }

    public function createTransaksi(array $data): TransaksiPembayaran
    {
        return TransaksiPembayaran::create($data);
    }

    public function findTransaksiByOrderId(string $orderId): ?TransaksiPembayaran
    {
        return TransaksiPembayaran::with('tagihan')->where('order_id', $orderId)->first();
    }

    public function updateTransaksi(string $id, array $data): TransaksiPembayaran
    {
        $transaksi = TransaksiPembayaran::findOrFail($id);
        $transaksi->update($data);

        return $transaksi->fresh('tagihan');
    }

    public function getTagihanByOwner(string $ownerId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = TagihanSewa::with(['user', 'kost', 'transaksiTerbaru'])
            ->whereHas('kost', function (Builder $q) use ($ownerId) {
                $q->where('user_id', $ownerId);
            });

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
        return TagihanSewa::with(['kost', 'user'])
            ->where('status', StatusTagihan::LUNAS->value)
            ->whereDate('periode_sewa_selesai', '<=', now()->addDays($daysAhead)->toDateString())
            ->whereDate('periode_sewa_selesai', '>=', now()->subDays(14)->toDateString())
            ->orderBy('periode_sewa_selesai', 'desc')
            ->get();
    }

    public function existsTagihanBerikutnya(string $userId, string $kostId, string $kamarNomor, $periodeMulai): bool
    {
        return TagihanSewa::where('user_id', $userId)
            ->where('kost_id', $kostId)
            ->where('kamar_nomor', $kamarNomor)
            ->whereDate('periode_sewa_mulai', '>=', $periodeMulai)
            ->whereNotIn('status', [StatusTagihan::BATAL->value])
            ->exists();
    }
}
