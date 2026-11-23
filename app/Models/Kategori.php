<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    use HasUuids;

    protected $table = "kategori";

    protected $primaryKey = 'kategori_id';

    protected $fillable = [
        "nama_kategori",
        "deskripsi"
    ];



    public function kosts() {

        return $this->hasMany(
            Kost::class,
            'kategori_id',
            'kategori_id'
        );

    }

    public function kost_kategori() {

        return $this->belongsToMany(

            Kost::class,
            'kategori_kost',
            'kategori_id',
            'kost_id'

        );


    }

}
