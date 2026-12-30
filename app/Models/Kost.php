<?php

namespace App\Models;

use App\Traits\HasSewaPricing;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kost extends Model
{
    use HasUuids, HasSewaPricing, SoftDeletes;

    protected $primaryKey = 'kost_id';

    protected $table = 'kosts';

    protected $fillable = [
        'user_id',
        'nama_kost',
        'jumlah_kamar',
        'status_kamar',
        'alamat',
        'latitude',
        'longitude',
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
            'latitude'                  => 'float',
            'longitude'                 => 'float',
            'harga'                     => 'integer',
            'biaya_listrik_air'         => 'integer',
            'biaya_kebersihan_keamanan' => 'integer',
            'diskon_persen'             => 'integer',
            'diskon_nominal'            => 'integer',
            'kapasitas_per_kamar'       => 'integer',
        ];
    }

    /**
     * Ambil harga sewa pokok bulanan kos, fallback ke harga kamar termurah bila harga kos 0/null.
     */
    protected function getHargaSewaPokok(): int
    {
        $basePrice = max(0, (int) ($this->harga ?? 0));
        if ($basePrice > 0) {
            return $basePrice;
        }

        if ($this->relationLoaded('kamars')) {
            $minKamarPrice = $this->kamars
                ->pluck('harga_sewa_per_bulan')
                ->map(static fn ($price): int => (int) $price)
                ->filter(static fn (int $price): bool => $price > 0)
                ->min();

            return $minKamarPrice ? (int) $minKamarPrice : 0;
        }

        $minKamarPrice = $this->kamars()
            ->where('harga_sewa_per_bulan', '>', 0)
            ->min('harga_sewa_per_bulan');

        return $minKamarPrice ? (int) $minKamarPrice : 0;
    }

    /**
     * Hitung ringkasan ketersediaan kamar dan jumlah tipe kamar kos secara konsisten.
     *
     * @return array<string, int|bool|string>
     */
    public function hitungRingkasanKamar(): array
    {
        if ($this->relationLoaded('kamars') && $this->kamars->isNotEmpty()) {
            $kamarsCount = $this->kamars->count();
            $unitSum = (int) $this->kamars->sum('jumlah_unit');
            $jumlahKamar = $unitSum > 0 ? $unitSum : (int) ($this->jumlah_kamar ?? 0);
            $kamarKosong = (int) $this->kamars->where('status_kamar', 'tersedia')->sum('sisa_unit');
        } else {
            $kamarsCount = $this->relationLoaded('kamars') ? 0 : (int) ($this->kamars_count ?? 0);
            $jumlahKamar = (int) ($this->jumlah_kamar ?? 0);
            $kamarKosong = max(0, (int) ($this->sisa_kamar ?? $jumlahKamar));
        }

        $kamarTerisi = max(0, $jumlahKamar - $kamarKosong);
        $statusKamar = $kamarsCount > 0
            ? ($kamarKosong > 0 ? 'Tersedia' : 'Penuh')
            : ($this->status_kamar ?: ($kamarKosong > 0 ? 'Tersedia' : 'Penuh'));

        return [
            'jumlah_kamar' => $jumlahKamar,
            'sisa_kamar'   => $kamarKosong,
            'kamar_kosong' => $kamarKosong,
            'kamar_terisi' => $kamarTerisi,
            'kamars_count' => $kamarsCount,
            'has_kamars'   => $kamarsCount > 0,
            'status_kamar' => $statusKamar,
        ];
    }

    /**
     * Tentukan apakah kos penuh berdasarkan unit kamar tersedia (bukan kolom status_kamar yang bisa basi).
     */
    public function isPenuh(): bool
    {
        if ($this->relationLoaded('kamars')) {
            if ($this->kamars->isNotEmpty()) {
                return (int) $this->kamars
                    ->where('status_kamar', 'tersedia')
                    ->where('sisa_unit', '>', 0)
                    ->sum('sisa_unit') <= 0;
            }
        } elseif ($this->kamars()->exists()) {
            return (int) $this->kamars()
                ->where('status_kamar', 'tersedia')
                ->where('sisa_unit', '>', 0)
                ->sum('sisa_unit') <= 0;
        }

        return strtolower(trim((string) ($this->status_kamar ?? ''))) === 'penuh';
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
