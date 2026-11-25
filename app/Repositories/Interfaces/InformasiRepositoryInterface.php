<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface InformasiRepositoryInterface extends BaseRepositoryInterface
{
    public function paginateAll(int $perPage = 10): LengthAwarePaginator;
}
