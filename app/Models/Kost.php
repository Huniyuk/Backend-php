<?php

namespace App\Models;

use App\Traits\HasSewaPricing;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kost extends Model
{
    use HasUuids, HasSewaPricing;

    protected $primaryKey = 'kost_id';

    protected $table = 'kosts';

    protected $fillable = [
        'user_id',
        'nama_kost',
        'jumlah_kamar',
        'status_kamar',
        'alamat',
        'harga',
        'biaya_listrik_air',
        'biaya_kebersihan_keamanan',
        'diskon_persen',
        'diskon_nominal',
        'kapasitas_per_kamar',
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
            'jumlah_kamar'              => 'integer',
            'sisa_kamar'                => 'integer',
            'harga'                     => 'integer',
            'biaya_listrik_air'         => 'integer',
            'biaya_kebersihan_keamanan' => 'integer',
            'diskon_persen'             => 'integer',
            'diskon_nominal'            => 'integer',
            'kapasitas_per_kamar'       => 'integer',
        ];
    }

    /**
     * Relasi daftar kamar milik kost ini.
     */
    public function kamars(): HasMany
    {
        return $this->hasMany(Kamar::class, 'kost_id', 'kost_id')
            ->orderBy('harga_sewa_per_bulan')
            ->orderBy('created_at');
    }

    public function kostUsers(): HasMany
    {
        return $this->hasMany(KostUser::class, 'kost_id', 'kost_id');
    }

    public function ownerKosts(): HasMany
    {
        return $this->hasMany(OwnerKost::class, 'kost_id', 'kost_id');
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

    public function informasi() {

        return $this->belongsToMany(

            Informasi::class,
            'informasi_kost',
            'informasi_id',
            'kost_id'

        );

    }

    public function media(): HasMany
    {
        return $this->hasMany(KostMedia::class, 'kost_id', 'kost_id')
            ->orderByDesc('is_utama')
            ->orderBy('urutan')
            ->orderBy('created_at');
    }

    public function isOwnedBy(User $user): bool
    {
        if ($this->user_id === $user->id) {
            return true;
        }

        if ($this->relationLoaded('ownerKosts')) {
            return $this->ownerKosts->contains('user_id', $user->id);
        }

        return $this->ownerKosts()->where('user_id', $user->id)->exists();
    }
}
