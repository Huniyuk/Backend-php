<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Fasilitas extends Model
{   
    use HasUuids;
    protected $primaryKey = 'fasilitas_id';

    protected $table = 'fasilitas';

    protected $fillable = [

        'nama_fasilitas'

    ];

    public function kost(): BelongsToMany
    {
        return $this->belongsToMany(
            Kost::class,
            'fasilitas_kos',
            'fasilitas_id',
            'kost_id'
        );
    }

    public function kamars(): BelongsToMany
    {
        return $this->belongsToMany(
            Kamar::class,
            'fasilitas_kamar',
            'fasilitas_id',
            'kamar_id'
        )->withTimestamps();
    }
    //
}
