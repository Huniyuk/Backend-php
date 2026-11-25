<?php

namespace App\Services\Contracts;

use App\Models\Fasilitas;

interface FasilitasServiceInterface
{
    public function tambahFasilitas(array $data): Fasilitas;
}
