<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KostUser extends Model
{

    protected $table = 'kost_users';


    protected $fillable = [

        'user_id',
        'kost_id',
        'tanggal_masuk',
        'durasi_bulan',
        'tanggal_keluar',
        'total_harga',
        'alasan_penolakan',
        'status'

    ];
    //
}
