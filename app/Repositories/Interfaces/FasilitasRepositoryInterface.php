<?php

namespace App\Repositories\Interfaces;

use App\Models\Fasilitas;

interface FasilitasRepositoryInterface extends BaseRepositoryInterface
{
    public function findByName(string $nama): ?Fasilitas;
}
