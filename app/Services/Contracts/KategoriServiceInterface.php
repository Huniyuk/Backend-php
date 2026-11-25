<?php

    namespace App\Services\Contracts;



    interface KategoriServiceInterface {


        public function tambah_kategori(array $data);

        public function lihat_kategoriKost($data);

        public function hapus_kategori($id);
    
    }







?>