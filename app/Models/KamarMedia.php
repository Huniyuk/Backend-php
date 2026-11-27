<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KamarMedia extends Model
{
    use HasUuids;

    protected $table = 'kamar_media';

    protected $fillable = [
        'kamar_id',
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

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id', 'kamar_id');
    }
}
