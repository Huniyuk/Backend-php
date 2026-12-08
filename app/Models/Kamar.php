<?php

namespace App\Models;

use App\Enums\StatusLaporanKerusakan;
use App\Traits\HasSewaPricing;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    use HasFactory, HasUuids, HasSewaPricing;

    protected $table = 'kamar';

    protected $primaryKey = 'kamar_id';

    protected $fillable = [
        'kost_id',
        'nama_kamar',
        'nomor_kamar',
        'tipe_kamar',
        'lantai',
        'ukuran_kamar',
        'harga_sewa_per_bulan',
        'biaya_listrik_air',
        'biaya_kebersihan_keamanan',
        'diskon_persen',
        'diskon_nominal',
        'kapasitas_maks',
        'jumlah_unit',
        'sisa_unit',
        'status_kamar',
        'deskripsi_kamar',
    ];

    protected function casts(): array
    {
        return [
            'harga_sewa_per_bulan'      => 'integer',
            'biaya_listrik_air'         => 'integer',
            'biaya_kebersihan_keamanan' => 'integer',
            'diskon_persen'             => 'integer',
            'diskon_nominal'            => 'integer',
            'kapasitas_maks'            => 'integer',
            'jumlah_unit'               => 'integer',
            'sisa_unit'                 => 'integer',
        ];
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(
            Fasilitas::class,
            'fasilitas_kamar',
            'kamar_id',
            'fasilitas_id'
        )->withTimestamps();
    }

    public function media(): HasMany
    {
        return $this->hasMany(KamarMedia::class, 'kamar_id', 'kamar_id')
            ->orderByDesc('is_utama')
            ->orderBy('urutan')
            ->orderBy('created_at');
    }

    public function tagihanSewas(): HasMany
    {
        return $this->hasMany(TagihanSewa::class, 'kamar_id', 'kamar_id');
    }

    public function laporanKerusakans(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'kamar_id', 'kamar_id');
    }

    public function kostUsers(): HasMany
    {
        return $this->hasMany(KostUser::class, 'kamar_id', 'kamar_id')
            ->latest();
    }

    public function penghuniAktif(): HasMany
    {
        return $this->hasMany(KostUser::class, 'kamar_id', 'kamar_id')
            ->where('status', 'disetujui')
            ->latest();
    }

    public function tiketAktif(): HasMany
    {
        return $this->hasMany(LaporanKerusakan::class, 'kamar_id', 'kamar_id')
            ->whereIn('status', [
                StatusLaporanKerusakan::MENUNGGU->value,
                StatusLaporanKerusakan::DALAM_PROSES->value,
            ])
            ->latest();
    }
}
