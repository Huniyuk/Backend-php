<?php

namespace App\Services\Contracts\Admin;

use App\Models\TransaksiPembayaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TransactionMonitoringServiceInterface
{
    public function getTransactions(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @return array<string, int>
     */
    public function getSummary(array $filters = []): array;

    public function getDetail(string $id): TransaksiPembayaran;
}
