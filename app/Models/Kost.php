<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kost extends Model
{
    protected $primaryKey = 'kost_id';
    protected $table = "kosts";

    protected $fillable = [
        "user_id",
        "nama_kost",
        "jumlah_kamar",
        "status_kamar",
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kamar' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
