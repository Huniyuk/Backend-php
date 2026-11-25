<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'notifikasi';

    protected $fillable = [
        'user_id',
        'kategori',
        'tipe_badge',
        'label_badge',
        'warna_badge',
        'judul',
        'pesan',
        'referensi_tipe',
        'referensi_id',
        'referensi_nomor',
        'pengirim_nama',
        'actions',
        'data_tambahan',
        'dibaca_pada',
    ];

    protected function casts(): array
    {
        return [
            'actions'       => 'array',
            'data_tambahan' => 'array',
            'dibaca_pada'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('dibaca_pada');
    }

    public function scopeRead($query)
    {
        return $query->whereNotNull('dibaca_pada');
    }

    public function getIsReadAttribute(): bool
    {
        return !is_null($this->dibaca_pada);
    }

    /**
     * Format waktu relatif ramah pengguna Indonesia.
     * Contoh: "10 menit yang lalu", "Kemarin, 14:40 WIB", "5 hari yang lalu"
     */
    public function getWaktuLaluAttribute(): string
    {
        $createdAt = $this->created_at ?? now();
        $now = now();

        if ($createdAt->isToday()) {
            $diffMinutes = (int) $createdAt->diffInMinutes($now);
            if ($diffMinutes < 1) {
                return 'Baru saja';
            }
            if ($diffMinutes < 60) {
                return "{$diffMinutes} menit yang lalu";
            }
            $diffHours = (int) $createdAt->diffInHours($now);
            return "{$diffHours} jam yang lalu";
        }

        if ($createdAt->isYesterday()) {
            return 'Kemarin, ' . $createdAt->format('H:i') . ' WIB';
        }

        if ($createdAt->greaterThanOrEqualTo($now->copy()->subDays(7))) {
            $diffDays = (int) $createdAt->diffInDays($now);
            return "{$diffDays} hari yang lalu";
        }

        return $createdAt->format('d M Y, H:i') . ' WIB';
    }

    /**
     * Pengelompokan periode sesuai UI Figma:
     * - "HARI INI (TERBARU)"
     * - "KEMARIN"
     * - "MINGGU INI"
     * - "LEBIH LAMA"
     */
    public function getPeriodeGrupAttribute(): string
    {
        $createdAt = $this->created_at ?? now();

        if ($createdAt->isToday()) {
            return 'HARI INI (TERBARU)';
        }

        if ($createdAt->isYesterday()) {
            return 'KEMARIN';
        }

        if ($createdAt->greaterThanOrEqualTo(now()->subDays(7)->startOfDay())) {
            return 'MINGGU INI';
        }

        return 'LEBIH LAMA';
    }
}
