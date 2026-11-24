<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiPembayaran extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'transaksi_pembayaran';

    protected $fillable = [
        'tagihan_id',
        'order_id',
        'metode_pembayaran',
        'tipe_pembayaran',
        'nomor_va',
        'bank',
        'qr_code_url',
        'deeplink_url',
        'nominal',
        'status_transaksi',
        'waktu_kadaluarsa',
        'waktu_pembayaran',
        'payload_gateway',
    ];

    protected function casts(): array
    {
        return [
            'nominal'          => 'integer',
            'waktu_kadaluarsa' => 'datetime',
            'waktu_pembayaran' => 'datetime',
            'payload_gateway'  => 'array',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id');
    }
}
