<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutRequest extends Model
{
    use HasUuids;

    protected $table = 'payout_requests';

    protected $fillable = [
        'owner_id',
        'wallet_id',
        'amount',
        'transfer_fee',
        'status',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'proof_url',
        'admin_note',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount'       => 'integer',
            'transfer_fee' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(OwnerWallet::class, 'wallet_id');
    }
}
