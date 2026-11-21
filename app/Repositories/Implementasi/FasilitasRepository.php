<?php

    namespace App\Repositories\Implementasi;


    use App\Models\Fasilitas;
    use App\Repositories\Contracts\FasilitasRepositoryInterface;


    class FasilitasRepository implements FasilitasRepositoryInterface {


        public function add_fasilitas(array $data) {

            $getinput = [

                'nama_fasilitas' => $data['nama_fasilitas']

            ];


            return Fasilitas::create($getinput);

        }
 
    }







?>