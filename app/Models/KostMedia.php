<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KostMedia extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'kost_media';

    protected $fillable = [
        'kost_id',
        'file_path',
        'file_name',
        'file_type',
        'tipe_media',
        'file_size',
        'is_utama',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_utama'  => 'boolean',
            'urutan'    => 'integer',
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }
}
