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


    public function user() {

        return $this->belongsTo(User::class, 'user_id', 'id');

    }

    public function kost() {

        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');

    }

    //
}
