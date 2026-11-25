<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ulasan extends Model
{
    use HasUuids;

    protected $primaryKey = 'ulasan_id';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $table = 'ulasan';

    protected $fillable = [
        'kost_users_id',
        'kost_id',
        'rating',
        'komentar',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kost_users_id', 'id');
    }

    public function kosts(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }
}
