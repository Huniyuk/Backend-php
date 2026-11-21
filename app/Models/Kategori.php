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
    ];



    public function kosts() {

        return $this->hasMany(
            Kost::class,
            'kategori_id',
            'kategori_id'
        );

    }
}
