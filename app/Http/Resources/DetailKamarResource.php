<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DetailKamarResource extends JsonResource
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
        $kapasitasMaks = max(1, (int) ($this->kapasitas_maks ?? 1));
        $jumlahOrang   = max(1, min((int) $request->query('jumlah_orang', 1), $kapasitasMaks));

        $hargaBulanan = $this->resource->hitungHargaSewaPerBulan();

        return [
            'id'              => $this->kamar_id,
            'kost_id'         => $this->kost_id,
            'nama_kamar'      => $this->nama_kamar,
            'nomor_kamar'     => $this->nomor_kamar,
            'tipe_kamar'      => $this->tipe_kamar,
            'lantai'          => $this->lantai,
            'ukuran_kamar'    => $this->ukuran_kamar,
            'jumlah_unit'     => $this->jumlah_unit ?? 1,
            'sisa_unit'       => $this->sisa_unit ?? 0,
            'status_kamar'    => $this->status_kamar,
            'deskripsi_kamar' => $this->deskripsi_kamar,
            'foto_utama'      => $this->whenLoaded('media', function () {
                $utama = $this->media->firstWhere('is_utama', true) ?? $this->media->first();

                return $utama?->file_path ? Storage::disk('public')->url($utama->file_path) : null;
            }),
            'foto_utama_path' => $this->whenLoaded('media', function () {
                $utama = $this->media->firstWhere('is_utama', true) ?? $this->media->first();

                return $utama?->file_path;
            }),
            'media'           => KamarMediaResource::collection($this->whenLoaded('media')),
            'fasilitas'       => $this->whenLoaded('fasilitas', fn () => $this->fasilitas->map(fn ($f) => [
                'id'             => $f->fasilitas_id,
                'nama_fasilitas' => $f->nama_fasilitas,
            ])->values()),
            'kost'            => $this->when($this->relationLoaded('kost') && $this->kost, fn () => [
                'id'                => $this->kost->kost_id,
                'nama_kost'         => $this->kost->nama_kost,
                'alamat'            => $this->kost->alamat,
                'status_verifikasi' => $this->kost->status_verifikasi,
                'owner'             => $this->kost->relationLoaded('user') && $this->kost->user ? [
                    'id'   => $this->kost->user->id,
                    'nama' => $this->kost->user->name,
                ] : null,
            ]),
            'harga' => [
                'sewa_per_bulan'                => $hargaBulanan['sewa_per_bulan'],
                'sewa_per_bulan_setelah_diskon' => $hargaBulanan['sewa_per_bulan_setelah_diskon'],
                'hemat_per_bulan'               => $hargaBulanan['hemat_per_bulan'],
                'ada_promo'                     => $hargaBulanan['ada_promo'],
                'biaya_listrik_air_per_orang'   => $this->biaya_listrik_air ?? 0,
                'biaya_kebersihan_keamanan'     => $this->biaya_kebersihan_keamanan ?? 0,
                'diskon_persen'                 => $hargaBulanan['diskon_persen'],
                'diskon_nominal'                => $hargaBulanan['diskon_nominal'],
                'kapasitas_maks'                => $kapasitasMaks,
            ],
            'simulasi_harga'  => $this->resource->hitungSimulasiHarga($durasiBulan, $jumlahOrang),
            'penghuni'        => $this->whenLoaded('penghuniAktif', function () {
                $aktif = $this->penghuniAktif->first();

                return $aktif ? new PenghuniKamarResource($aktif) : null;
            }),
            'penghuni_list'   => $this->whenLoaded('penghuniAktif', fn () => PenghuniKamarResource::collection($this->penghuniAktif)),
            'jumlah_tiket_aktif' => $this->whenLoaded('tiketAktif', fn () => $this->tiketAktif->count()),
            'tiket_aktif'     => $this->whenLoaded('tiketAktif', fn () => $this->tiketAktif->map(fn ($t) => [
                'id'          => $t->id,
                'nomor_tiket' => $t->nomor_tiket,
                'judul'       => $t->judul,
                'kategori'    => $t->kategori,
                'status'      => $t->status,
                'prioritas'   => $t->prioritas,
            ])->values()),
            'created_at'      => $this->created_at?->toISOString(),
            'updated_at'      => $this->updated_at?->toISOString(),
        ];
    }
}
