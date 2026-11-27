<?php

namespace App\Traits;

trait HasSewaPricing
{
    /**
     * Ambil harga sewa pokok bulanan sebelum diskon.
     */
    protected function getHargaSewaPokok(): int
    {
        return max(0, (int) ($this->harga_sewa_per_bulan ?? $this->harga ?? 0));
    }

    /**
     * Ambil kapasitas maksimum penghuni per kamar.
     */
    protected function getKapasitasMaks(): int
    {
        return max(1, (int) ($this->kapasitas_maks ?? $this->kapasitas_per_kamar ?? 1));
    }

    /**
     * Hitung ringkasan harga sewa per bulan setelah diskon yang ditentukan owner.
     *
     * @return array<string, mixed>
     */
    public function hitungHargaSewaPerBulan(): array
    {
        $hargaAsli          = $this->getHargaSewaPokok();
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
        $kapasitasMaks = $this->getKapasitasMaks();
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
                'subtotal_sewa_asli'   => $subtotalSewaAsli,
                'subtotal_sewa'        => $subtotalSewa,
                'subtotal_listrik_air' => $subtotalListrikAir,
                'subtotal_kebersihan'  => $subtotalKebersihan,
                'subtotal'             => $subtotal,
                'diskon_persen'        => $ringkasanBulanan['diskon_persen'],
                'diskon_nominal'       => $ringkasanBulanan['diskon_nominal'],
                'diskon_per_bulan'     => $diskonPerBulan,
                'total_diskon'         => $totalDiskon,
            ],
            'total_tagihan'               => $totalTagihan,
        ];
    }
}
