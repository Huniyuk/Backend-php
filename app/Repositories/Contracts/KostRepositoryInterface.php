<?php

    namespace App\Repositories\Contracts;


    interface KostRepositoryInterface {
        public function create_kost(array $data);
        public function view_all();

        public function viewDetailKost($id);

        public function update_kost(array $data);

        public function delete_kost($id);

        public function filter(array $data);

        public function verifikasi($id, $status);
    
    }





?>