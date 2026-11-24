<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanNotifikasi extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'pengaturan_notifikasi';

    protected $fillable = [
        'user_id',
        'notif_tagihan',
        'notif_laporan',
        'notif_info_kamar',
        'notif_promo',
        'email_notif',
        'whatsapp_notif',
    ];

    protected function casts(): array
    {
        return [
            'notif_tagihan'    => 'boolean',
            'notif_laporan'    => 'boolean',
            'notif_info_kamar' => 'boolean',
            'notif_promo'      => 'boolean',
            'email_notif'      => 'boolean',
            'whatsapp_notif'   => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
