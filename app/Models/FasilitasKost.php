<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FasilitasKost extends Model
{

    protected $table = 'fasilitas_kos';

    protected $fillable = [

        'kost_id',
        'fasilitas_id'

    ];
    //
}
