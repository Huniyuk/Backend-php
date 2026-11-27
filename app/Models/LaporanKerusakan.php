<?php

namespace App\Models;

use App\Enums\KategoriKerusakan;
use App\Enums\PrioritasLaporanKerusakan;
use App\Enums\StatusLaporanKerusakan;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanKerusakan extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'laporan_kerusakan';

    protected $fillable = [
        'nomor_tiket',
        'user_id',
        'kost_id',
        'kamar_id',
        'kamar_nomor',
        'kategori',
        'judul',
        'deskripsi',
        'status',
        'prioritas',
        'kontak_pelapor',
        'nama_teknisi',
        'catatan_penanganan',
        'jadwal_perbaikan',
        'tanggal_selesai',
    ];

    protected function casts(): array
    {
        return [
            'jadwal_perbaikan' => 'datetime',
            'tanggal_selesai'  => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (LaporanKerusakan $laporan) {
            if (empty($laporan->nomor_tiket)) {
                $laporan->nomor_tiket = static::generateNomorTiket();
            }
        });
    }

    public static function generateNomorTiket(): string
    {
        do {
            $nomor = 'PROP-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (static::where('nomor_tiket', $nomor)->exists());

        return $nomor;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class, 'kost_id', 'kost_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id', 'kamar_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(LaporanKerusakanFile::class, 'laporan_kerusakan_id');
    }
}
