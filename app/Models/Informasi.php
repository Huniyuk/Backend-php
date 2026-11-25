<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Informasi extends Model
{
    use HasUuids;

    protected $primaryKey = 'informasi_id';

    protected $table = 'informasi';


    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [

        'informasi'

    ];


    public function kost() {

        return $this->belongsToMany(

            Kost::class,
            'informasi_kost',
            'informasi_id',
            'kost_id'

        );

    }
    //
}
