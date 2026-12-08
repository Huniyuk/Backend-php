<?php

namespace App\Http\Resources;

use App\Support\PublicStorageUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DetailkostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (is_null($this->resource)) {
            return [];
        }

        $durasiBulan   = max(1, (int) $request->query('durasi_bulan', 1));
        $kapasitasMaks = max(1, (int) ($this->kapasitas_per_kamar ?? 1));
        $jumlahOrang   = max(1, min((int) $request->query('jumlah_orang', 1), $kapasitasMaks));

        $hargaBulanan = $this->resource->hitungHargaSewaPerBulan();
        $ringkasanKamar = $this->resource->hitungRingkasanKamar();

        return [
            'id'                => $this->kost_id,
            'nama_kost'         => $this->nama_kost,
            'jumlah_kamar'      => $ringkasanKamar['jumlah_kamar'],
            'sisa_kamar'        => $ringkasanKamar['sisa_kamar'],
            'kamar_kosong'      => $ringkasanKamar['kamar_kosong'],
            'kamar_terisi'      => $ringkasanKamar['kamar_terisi'],
            'kamars_count'      => $ringkasanKamar['kamars_count'],
            'has_kamars'        => $ringkasanKamar['has_kamars'],
            'status_kamar'      => $ringkasanKamar['status_kamar'],
            'alamat'            => $this->alamat,
            'deskripsi'         => $this->deskripsi,
            'status_verifikasi' => $this->status_verifikasi,
            'catatan_admin'     => $this->catatan_admin,
            'foto_kost'         => PublicStorageUrl::resolve($this->foto_kost),
            'media'             => KostMediaResource::collection($this->whenLoaded('media')),

            'kategori' => [
                'nama_kategori' => $this->kategori?->nama_kategori,
            ],

            'fasilitas' => [
                'nama_fasilitas' => $this->fasilitas->isEmpty()
                    ? 'Belum ada fasilitas'
                    : $this->fasilitas->pluck('nama_fasilitas'),
            ],

            'owner' => [
                'nama' => $this->user?->name,
            ],

            'harga' => [
                'sewa_per_bulan'                => $hargaBulanan['sewa_per_bulan'],
                'sewa_per_bulan_setelah_diskon' => $hargaBulanan['sewa_per_bulan_setelah_diskon'],
                'hemat_per_bulan'               => $hargaBulanan['hemat_per_bulan'],
                'ada_promo'                     => $hargaBulanan['ada_promo'],
                'biaya_listrik_air_per_orang'   => $this->biaya_listrik_air ?? 0,
                'biaya_kebersihan_keamanan'     => $this->biaya_kebersihan_keamanan ?? 0,
                'diskon_persen'                 => $hargaBulanan['diskon_persen'],
                'diskon_nominal'                => $hargaBulanan['diskon_nominal'],
                'kapasitas_per_kamar'           => $kapasitasMaks,
            ],

            'simulasi_harga' => $this->resource->hitungSimulasiHarga($durasiBulan, $jumlahOrang),
            'kamars'         => KamarResource::collection($this->whenLoaded('kamars')),
        ];
    }
}
