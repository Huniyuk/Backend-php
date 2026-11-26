<?php

    namespace App\Repositories\Implementasi; 

    use App\Models\Informasi;
    use App\Models\InformasiKost;
    use App\Models\Kost;
    use App\Repositories\Contracts\InformasiRepositoryInterface;

    class InformasiRepository implements InformasiRepositoryInterface {

        
        public function store(array $data) {


            $data_kost = Kost::where('nama_kost',$data['nama_kost'])->first();

            $getinput = [

                'informasi' => $data['informasi']

            ];

            $data_informasi = Informasi::create($getinput);

            $inputInformasi = [

                'informasi_id' => $data_informasi->informasi_id,
                'kost_id' => $data_kost->kost_id
    

            ];


            InformasiKost::create($inputInformasi);


            return $data_informasi;

        }

        public function update($id,array $data) {

            $data_kost = Kost::where('nama_kost',$data['nama_kost'])->first();

            $data_informasi = Informasi::where('informasi_id',$id)->first();

            
            $getinput = [

                'informasi' => $data['informasi']

            ];


            $inputInformasi = [

                'informasi_id' => $data_informasi->informasi_id,
                'kost_id' => $data_kost->kost_id
    

            ];


            InformasiKost::update($inputInformasi);

            $data_informasi->update($getinput);

            return $data_informasi;



        }

        public function delete($id) {

            $data_informasi = Informasi::where('informasi_id', $id)->first();
            $data_informasi_kost = InformasiKost::where('informasi_id',$id)->first();

            $data_informasi_kost->delete();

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