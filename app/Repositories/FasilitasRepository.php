<?php

namespace App\Repositories;

use App\Models\Fasilitas;
use App\Repositories\Interfaces\FasilitasRepositoryInterface;

class FasilitasRepository extends BaseRepository implements FasilitasRepositoryInterface
{
    public function __construct(Fasilitas $model)
    {
        parent::__construct($model);
    }

    public function findByName(string $nama): ?Fasilitas
    {
        return $this->model->newQuery()
            ->where('nama_fasilitas', $nama)
            ->first();
    }
}
