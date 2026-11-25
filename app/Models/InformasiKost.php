<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformasiKost extends Model
{

    protected $table = 'informasi_kost';


    protected $fillable = [

        'informasi_id',
        'kost_id'


    ];

    //
}
