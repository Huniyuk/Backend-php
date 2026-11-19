<?php

    namespace App\Repositories\Implementasi;


    use App\Models\Kost;
    use App\Repositories\Contracts\KostRepositoryInterface;
    use App\Repositories\Implementasi\KategoriRepository;


    class KostRepository implements KostRepositoryInterface {


        protected $kategoriRepository;
        public function __construct(KategoriRepository $kategoriRepository) {

            $this->kategoriRepository = $kategoriRepository;

        } 

        public function create_kost(array $data) {

            $getinput = [
                'user_id' => $data['user_id'] ?? auth()->id(),
                'nama_kost' => $data['nama_kost'],
                'jumlah_kamar' => $data['jumlah_kamar'],
                'status_kamar' => $data['status_kamar'],
                'alamat' => $data['alamat'] ?? null,
                'harga' => $data['harga'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'status_verifikasi' => $data['status_verifikasi'] ?? 'pending',
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'foto_kost' => $data['foto_kost'] ?? null,
                'kategori_id' => $data['kategori_id'] ?? null,
                'sisa_kamar' => $data['sisa_kamar'] ?? null,
            ];

            return Kost::create($getinput);
        }

        public function view_all() {

            return Kost::all();

        }

        public function view_kost($id) {

            return Kost::findOrFail($id);

        }

        public function update_kost(array $data) {
            $id = $data['kost_id'] ?? $data['id'] ?? null;
            $kost = $id ? Kost::find($id) : null;
            if (!$kost) {
                $kost = Kost::first();
            }

            if (!$kost) {
                return null;
            }

            $updateData = array_filter([
                'nama_kost' => $data['nama_kost'] ?? null,
                'jumlah_kamar' => $data['jumlah_kamar'] ?? null,
                'status_kamar' => $data['status_kamar'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'harga' => $data['harga'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'status_verifikasi' => $data['status_verifikasi'] ?? null,
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'foto_kost' => $data['foto_kost'] ?? null,
                'kategori_id' => $data['kategori_id'] ?? null,
                'sisa_kamar' => $data['sisa_kamar'] ?? null,
            ], fn($val) => !is_null($val));

            $kost->update($updateData);

            return $kost->fresh();
        }

        public function delete_kost($id) {

            $data_kost = Kost::find($id);

            return $data_kost ? $data_kost->delete() : false;

        }


    }







?>
