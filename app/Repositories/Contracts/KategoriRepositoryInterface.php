<?php

    namespace App\Repositories\Contracts;


    interface KategoriRepositoryInterface {

        public function create_kategori(array $data);
        public function viewKategoriByname($nama);

        public function viewKategoriKost($data);

        public function delete($id);




    }








?>