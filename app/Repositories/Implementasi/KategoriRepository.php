<?php

    namespace App\Repositories\Implementasi;

    use App\Models\Kategori;
    use App\Models\Kost;
    use App\Repositories\Contracts\KategoriRepositoryInterface;



    class KategoriRepository implements KategoriRepositoryInterface {

        public function create_kategori(array $data) {

            $getinput = [

                "nama_kategori" => $data['nama_kategori'],
                "deskripsi" => $data['deskripsi'] ?? null

            ];


            return Kategori::create($getinput);

        }

        public function viewKategoriByname($nama) {

            return Kategori::where("nama_kategori",$nama)->first();

        }


        public function viewKategoriKost($data) {

            return Kost::with('kategori')->when($data,function ($query) use ($data) {
                
                $query->whereHas('kategori', function ($q) use ($data) {

                    $q->where('nama_kategori', $data);

                });

            })

            ->paginate(10);

        }

        public function delete($id) {
            
            $data_kategori = Kategori::where('kategori_id',$id)->first();

            $data_kategori->delete();

            return $data_kategori;

        }

    }






?>