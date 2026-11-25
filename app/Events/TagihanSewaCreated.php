<?php

namespace App\Events;

use App\Models\TagihanSewa;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TagihanSewaCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TagihanSewa $tagihan,
        public readonly ?User $issuer = null
    ) {}
}
