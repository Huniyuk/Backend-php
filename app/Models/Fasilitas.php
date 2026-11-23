<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

use Illuminate\Database\Eloquent\Model;

class Fasilitas extends Model
{   
    use HasUuids;
    protected $primaryKey = 'fasilitas_id';

    protected $table = 'fasilitas';

    protected $fillable = [

        'nama_fasilitas'

    ];

    public function kost() {

        return $this->belongsToMany(

            Kost::class,
            'fasilitas_kos',
            'fasilitas_id',
            'kost_id'

        );

    }
    //
}
