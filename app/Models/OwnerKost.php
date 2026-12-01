<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OwnerKost extends Model
{

    protected $table = 'owner_kost';


    protected $fillable = [

        'user_id',
        'kost_id'

    ];



public function kost()
{
    return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
}
    //
}
