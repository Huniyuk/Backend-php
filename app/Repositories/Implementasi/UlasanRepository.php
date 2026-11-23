<?php

    namespace App\Repositories\Implementasi;


    use App\Models\Kost;
    use App\Models\Ulasan;
    use App\Repositories\Contracts\UlasanRepositoryInterface;



    class UlasanRepository implements UlasanRepositoryInterface {

        public function addUlasan(array $data,$user_id) {

        
            $data_kost = Kost::where('nama_kost',$data['nama_kost'])->first();

            $getInput = [

                'kost_users_id' => $user_id,
                'kost_id' => $data_kost->kost_id,
                'rating' => $data['rating'],
                'komentar' => $data['komentar']

            ];


            return Ulasan::create($getInput);

        }

        public function viewAll() {

            return Ulasan::all();

        }

        public function delete($id,$user_id) {

            $data_ulasan = Ulasan::where('ulasan_id',$id)->where('kost_users_id',$user_id)->firstOrFail();

            $data_ulasan->delete();
            return $data_ulasan;


        }

        public function update($id, $user_id, array $data) {

            $data_ulasan = Ulasan::where('ulasan_id', $id)->where('kost_users_id',$user_id)->firstOrFail();

            $data_kost = Kost::where('nama_kost', $data['nama_kost'])->first();

            $getinput = [

                'rating' => $data['rating'],
                'kost_id' => $data_kost->kost_id,
                'komentar' => $data['komentar']


            ];

            $data_ulasan->update($getinput);


            return $data_ulasan;

            


        }



    }










?>