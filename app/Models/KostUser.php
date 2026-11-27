<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KostUser extends Model
{
    protected $table = 'kost_users';

    protected $fillable = [
        'user_id',
        'kost_id',
        'kamar_id',
        'tagihan_id',
        'tanggal_masuk',
        'durasi_bulan',
        'jumlah_penghuni',
        'nama_penghuni',
        'tanggal_keluar',
        'total_harga',
        'alasan_penolakan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'durasi_bulan'    => 'integer',
            'jumlah_penghuni' => 'integer',
            'total_harga'     => 'integer',
            'nama_penghuni'   => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id', 'kamar_id');
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(TagihanSewa::class, 'tagihan_id', 'id');
    }
}
