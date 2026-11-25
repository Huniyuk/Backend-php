<?php

namespace App\Events;

use App\Models\LaporanKerusakan;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LaporanKerusakanStatusUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LaporanKerusakan $laporan,
        public readonly ?User $staff = null
    ) {}
}
