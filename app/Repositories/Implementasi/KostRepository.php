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
                'alamat' => $data['alamat'],
                'harga' => $data['harga']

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


            $getinput = [

                'nama_kost' => $data['nama_kost'],
                'jumlah_kamar' => $data['jumlah_kamar'],
                'status_kamar'=> $data['status_kamar'],
                'alamat' => $data['alamat'],
                'harga' => $data['harga'],
                'deskripsi' => $data['deskripsi'],
                'status_verifikasi' => $data['status_verifikasi'],
                'catatan_admin' => $data['catatan_admin'],
                'foto_kost' => $data['foto_kost'],
                'kategori_id' => $data['nama_kategori']

            ];


            return Kost::update($getinput);

        }


        public function delete_kost($id) {

            $data_kost = Kost::find($id);


            return $data_kost->delete();

        }


    }







?>
