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
     * Hitung ringkasan harga sewa per bulan setelah diskon yang ditentukan owner.
     *
     * @return array<string, mixed>
     */
    public function hitungHargaSewaPerBulan(): array
    {
        $hargaAsli          = max(0, (int) ($this->harga ?? 0));
        $diskonPersen       = max(0, min(100, (int) ($this->diskon_persen ?? 0)));
        $diskonNominalInput = max(0, (int) ($this->diskon_nominal ?? 0));

        $potonganPersen     = (int) floor($hargaAsli * $diskonPersen / 100);
        $hematPerBulan      = min($hargaAsli, $diskonNominalInput + $potonganPersen);
        $hargaSetelahDiskon = max(0, $hargaAsli - $hematPerBulan);

        return [
            'sewa_per_bulan'                => $hargaAsli,
            'sewa_per_bulan_setelah_diskon' => $hargaSetelahDiskon,
            'hemat_per_bulan'               => $hematPerBulan,
            'diskon_persen'                 => $diskonPersen,
            'diskon_nominal'                => $diskonNominalInput,
            'ada_promo'                     => $hematPerBulan > 0,
        ];
    }

    /**
     * Simulasi rincian & total tagihan sewa berdasarkan durasi bulan dan jumlah penghuni.
     *
     * @return array<string, mixed>
     */
    public function hitungSimulasiHarga(int $durasiBulan = 1, int $jumlahOrang = 1): array
    {
        $durasiBulan   = max(1, $durasiBulan);
        $kapasitasMaks = max(1, (int) ($this->kapasitas_per_kamar ?? 1));
        $jumlahOrang   = max(1, min($jumlahOrang, $kapasitasMaks));

        $ringkasanBulanan  = $this->hitungHargaSewaPerBulan();
        $hargaAsliPerBulan = $ringkasanBulanan['sewa_per_bulan'];
        $hargaNetPerBulan  = $ringkasanBulanan['sewa_per_bulan_setelah_diskon'];
        $diskonPerBulan    = $ringkasanBulanan['hemat_per_bulan'];

        $listrikAirPerOrang = max(0, (int) ($this->biaya_listrik_air ?? 0));
        $kebersihanKeamanan = max(0, (int) ($this->biaya_kebersihan_keamanan ?? 0));

        // Biaya bulanan bertambah linear sesuai durasi bulan (misal 1 bulan 10.000 -> 2 bulan 20.000)
        $subtotalSewaAsli   = $hargaAsliPerBulan * $durasiBulan;
        $totalDiskon        = $diskonPerBulan * $durasiBulan;
        $subtotalSewa       = $hargaNetPerBulan * $durasiBulan;
        $subtotalListrikAir = $listrikAirPerOrang * $jumlahOrang * $durasiBulan;
        $subtotalKebersihan = $kebersihanKeamanan * $durasiBulan;

        $subtotal     = $subtotalSewaAsli + $subtotalListrikAir + $subtotalKebersihan;
        $totalTagihan = max(0, $subtotalSewa + $subtotalListrikAir + $subtotalKebersihan);

        return [
            'durasi_bulan'                => $durasiBulan,
            'jumlah_orang'                => $jumlahOrang,
            'kapasitas_maks'              => $kapasitasMaks,
            'jumlah_input_nama'           => $jumlahOrang,
            'input_nama_penghuni'         => array_map(
                fn (int $urutan): array => [
                    'urutan'      => $urutan,
                    'field'       => "nama_penghuni_{$urutan}",
                    'label'       => $jumlahOrang === 1
                        ? 'Nama Lengkap Penyewa'
                        : "Nama Lengkap Penyewa {$urutan}",
                    'placeholder' => $jumlahOrang === 1
                        ? 'Masukkan nama lengkap sesuai KTP'
                        : "Masukkan nama lengkap penghuni ke-{$urutan} sesuai KTP",
                    'wajib'       => true,
                ],
                range(1, $jumlahOrang)
            ),
            'harga_sewa_per_bulan'        => $hargaAsliPerBulan,
            'harga_sewa_setelah_diskon'   => $hargaNetPerBulan,
            'biaya_listrik_air_per_orang' => $listrikAirPerOrang,
            'biaya_kebersihan_keamanan'   => $kebersihanKeamanan,
            'rincian' => [
                'subtotal_sewa_asli'      => $subtotalSewaAsli,
                'subtotal_sewa'           => $subtotalSewa,
                'subtotal_listrik_air'    => $subtotalListrikAir,
                'subtotal_kebersihan'     => $subtotalKebersihan,
                'subtotal'                => $subtotal,
                'diskon_persen'           => $ringkasanBulanan['diskon_persen'],
                'diskon_nominal'          => $ringkasanBulanan['diskon_nominal'],
                'diskon_per_bulan'        => $diskonPerBulan,
                'total_diskon'            => $totalDiskon,
            ],
            'total_tagihan'               => $totalTagihan,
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
}
