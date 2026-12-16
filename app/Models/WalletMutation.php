<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletMutation extends Model
{
    use HasUuids;

    protected $table = 'wallet_mutations';

    protected $fillable = [
        'wallet_id',
        'tagihan_id',
        'kost_id',
        'type',
        'category',
        'gross_amount',
        'fee_amount',
        'net_amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'gross_amount' => 'integer',
            'fee_amount'   => 'integer',
            'net_amount'   => 'integer',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(OwnerWallet::class, 'wallet_id');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id');
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }
}
