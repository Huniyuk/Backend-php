<?php

namespace App\Models;

use App\Enums\KategoriKerusakan;
use App\Enums\PrioritasLaporanKerusakan;
use App\Enums\StatusLaporanKerusakan;
use Illuminate\Database\Eloquent\Casts\Attribute;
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

    /**
     * Pastikan kategori selalu tersimpan sebagai JSON array dan terbaca sebagai array.
     */
    protected function kategori(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value): array {
                if (is_array($value)) {
                    return array_values($value);
                }

                if (! is_string($value) || trim($value) === '') {
                    return [];
                }

                $decoded = json_decode($value, true);

                if (is_array($decoded)) {
                    return array_values($decoded);
                }

                return [$value];
            },
            set: function (mixed $value): string {
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    $items = is_array($decoded) ? $decoded : [$value];
                } elseif (is_array($value)) {
                    $items = $value;
                } else {
                    $items = [];
                }

                $normalized = array_values(array_unique(array_filter(
                    array_map(static fn (mixed $item): string => trim((string) $item), $items),
                    static fn (string $item): bool => $item !== ''
                )));

                return json_encode($normalized, JSON_THROW_ON_ERROR);
            }
        );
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
