<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnerWallet extends Model
{
    use HasUuids;

    protected $table = 'owner_wallets';

    protected $fillable = [
        'owner_id',
        'balance',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(WalletMutation::class, 'wallet_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(PayoutRequest::class, 'wallet_id');
    }
}
