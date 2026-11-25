<?php

    namespace App\Repositories\Implementasi; 

    use App\Models\Informasi;
    use App\Repositories\Contracts\InformasiRepositoryInterface;

    class InformasiRepository implements InformasiRepositoryInterface {

        
        public function store(array $data) {

            $getinput = [

                'informasi' => $data['informasi']

            ];


            return Informasi::create($getinput);

        }

        public function update($id,array $data) {

            $data_informasi = Informasi::where('informasi_id',$id)->first();

            $getinput = [

                'informasi' => $data['informasi']

            ];

            $data_informasi->update($getinput);

            return $data_informasi;



        }

        public function delete($id) {

            $data_informasi = Informasi::where('informasi_id', $id)->first();


            $data_informasi->delete();

            return $data_informasi;

        }


        public function index($id) {

            $data_informasi = Informasi::where('informasi_id', $id)->first();


            return $data_informasi;


        }

        public function viewAll() {

            $data_informasi = Informasi::all();


            return $data_informasi;

        }
    }














?>