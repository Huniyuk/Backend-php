<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kost extends Model
{
    use HasUuids;

    protected $primaryKey = 'kost_id';

    protected $table = 'kosts';

    protected $fillable = [
        'user_id',
        'nama_kost',
        'jumlah_kamar',
        'status_kamar',
        'alamat',
        'harga',
        'deskripsi',
        'status_verifikasi',
        'catatan_admin',
        'foto_kost',
        'kategori_id',
        'sisa_kamar',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kamar' => 'integer',
            'sisa_kamar' => 'integer',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(
            Kategori::class,
            'kategori_id',
            'kategori_id'
        );
    }


    public function kategori_kost() {

        return $this->belongsToMany(

            Kategori::class,
            'kategori_kost',
            'kost_id',
            'kategori_id'

        );

    }



    public function fasilitas() {

        return $this->belongsToMany(

            Fasilitas::class,
            'fasilitas_kos',
            'kost_id',
            'fasilitas_id'

        );

    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id'
        );
    }

    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(
            LaporanKerusakan::class,
            'kost_id',
            'kost_id'
        );
    }

    public function tagihanSewas(): HasMany
    {
        return $this->hasMany(
            TagihanSewa::class,
            'kost_id',
            'kost_id'
        );
    }
}
