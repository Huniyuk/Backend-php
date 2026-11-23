<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;



class Ulasan extends Model
{
    use HasUuids;

    protected $primaryKey = 'ulasan_id';

    public $incrementing = false;

    protected $KeyType = 'string';

    protected $table = 'ulasan';


    protected $fillable = [

        'kost_users_id',
        'kost_id',
        'rating',
        'komentar',
        'rating'

    ];


    public function users() {

        return $this->belongsTo(
            User::class,
            'kost_users_id',
            'id'
        );

    }

    public function kosts() {

        return $this->belongsTo(

            Kost::class,
            'kost_id',
            'kost_id'

        );

    }

    //
}
