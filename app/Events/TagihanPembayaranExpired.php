<?php

namespace App\Events;

use App\Models\TagihanSewa;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TagihanPembayaranExpired
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TagihanSewa $tagihan
    ) {}
}
