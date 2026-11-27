<?php

namespace App\Repositories\Interfaces;

interface AdminDashboardRepositoryInterface
{
    public function getPermintaanKemitraanStats(): array;

    public function getPenggunaAktifStats(): array;

    public function getVolumeTransaksiStats(): array;
}
