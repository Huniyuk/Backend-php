<?php

namespace App\Repositories;

use App\Models\Informasi;
use App\Repositories\Interfaces\InformasiRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class InformasiRepository extends BaseRepository implements InformasiRepositoryInterface
{
    public function __construct(Informasi $model)
    {
        parent::__construct($model);
    }

    public function paginateAll(int $perPage = 10): LengthAwarePaginator
    {
        return $this->paginate($perPage);
    }
}
