<?php

namespace App\Services;

use App\Models\Fasilitas;
use App\Repositories\Interfaces\FasilitasRepositoryInterface;
use App\Services\Contracts\FasilitasServiceInterface;

class FasilitasService implements FasilitasServiceInterface
{
    public function __construct(
        protected FasilitasRepositoryInterface $fasilitasRepository
    ) {}

    public function tambahFasilitas(array $data): Fasilitas
    {
        /** @var Fasilitas */
        return $this->fasilitasRepository->create([
            'nama_fasilitas' => $data['nama_fasilitas'],
        ]);
    }
}
