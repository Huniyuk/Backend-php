<?php

namespace App\Events;

use App\Models\LaporanKerusakan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LaporanKerusakanCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly LaporanKerusakan $laporan
    ) {}
}
