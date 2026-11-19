<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Kost extends Model
{

    use HasUuids;
    protected $primaryKey = 'kost_id';
    protected $table = "kosts";

    protected $fillable = [

        "nama_kost",
        "jumlah_kamar",
        "status_kamar",
        "alamat",
        "harga",
        "deskripsi",
        "status_verifikasi",
        "catatan_admin",
        "foto_kost",
        "kategori_id"

    ];


    protected function casts(): array
    {
        return [
            'jumlah_kamar' => 'integer',
        ];
    }


    public function kategori() {

        return $this->belongsTo(Kategori::class,'kategori_id','kategori_id');

    }
    //
}
