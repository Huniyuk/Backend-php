<?php

namespace App\Models;

use App\Enums\StatusTagihan;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TagihanSewa extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'tagihan_sewa';

    protected $fillable = [
        'nomor_tagihan',
        'nomor_invoice',
        'user_id',
        'kost_id',
        'kamar_id',
        'kamar_nomor',
        'periode_sewa_mulai',
        'periode_sewa_selesai',
        'jatuh_tempo',
        'biaya_sewa',
        'biaya_listrik_air',
        'biaya_kebersihan_keamanan',
        'diskon',
        'total_tagihan',
        'platform_fee',
        'owner_net_amount',
        'status',
        'tanggal_bayar',
        'auto_debit',
        'catatan',
        'wa_terkirim_pada',
        'wa_terkirim_count',
        'wa_terakhir_status',
    ];

    protected function casts(): array
    {
        return [
            'periode_sewa_mulai'       => 'date',
            'periode_sewa_selesai'     => 'date',
            'jatuh_tempo'              => 'datetime',
            'tanggal_bayar'            => 'datetime',
            'wa_terkirim_pada'         => 'datetime',
            'wa_terkirim_count'        => 'integer',
            'biaya_sewa'               => 'integer',
            'biaya_listrik_air'        => 'integer',
            'biaya_kebersihan_keamanan' => 'integer',
            'diskon'                   => 'integer',
            'total_tagihan'            => 'integer',
            'platform_fee'             => 'integer',
            'owner_net_amount'         => 'integer',
            'auto_debit'               => 'boolean',
        ];
    }

    public function getWaTerkirimHariIniAttribute(): bool
    {
        return $this->wa_terkirim_pada ? $this->wa_terkirim_pada->isToday() : false;
    }

    protected static function booted(): void
    {
        static::creating(function (TagihanSewa $tagihan) {
            if (empty($tagihan->nomor_tagihan)) {
                $tagihan->nomor_tagihan = static::generateNomorTagihan();
            }

            if (empty($tagihan->total_tagihan)) {
                $subtotal = ($tagihan->biaya_sewa ?? 0)
                    + ($tagihan->biaya_listrik_air ?? 0)
                    + ($tagihan->biaya_kebersihan_keamanan ?? 0);
                $diskon = $tagihan->diskon ?? 0;
                $tagihan->total_tagihan = max(0, $subtotal - $diskon);
            }
        });
    }

    public static function generateNomorTagihan(): string
    {
        do {
            $nomor = 'TAG-' . now()->format('Ym') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('nomor_tagihan', $nomor)->exists());

        return $nomor;
    }

    public static function generateNomorInvoice(): string
    {
        do {
            $nomor = '#INV/KP-' . now()->format('Ym') . '/' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('nomor_invoice', $nomor)->exists());

        return $nomor;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id', 'kamar_id');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(TransaksiPembayaran::class, 'tagihan_id');
    }

    public function transaksiTerbaru(): HasOne
    {
        // Jangan pakai latestOfMany(): ia meng-agregasi primary key (MAX(uuid)),
        // yang gagal di Postgres ("function max(uuid) does not exist").
        return $this->hasOne(TransaksiPembayaran::class, 'tagihan_id')
            ->latest('created_at')
            ->latest('id');
    }
}
