<?php

    namespace App\Repositories\Implementasi;

    use App\Models\Kategori;
    use App\Repositories\Contracts\KategoriRepositoryInterface;



    class KategoriRepository implements KategoriRepositoryInterface {

        public function create_kategori(array $data) {

            $getinput = [

                "nama_kategori" => $data['nama_kategori']

            ];


            return Kategori::create($getinput);

        }

        public function viewKategoriByname($nama) {

            return Kategori::where("nama_kategori",$nama)->first();

        }

    }






?>