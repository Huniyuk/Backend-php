<?php

    namespace App\Repositories\Contracts;


    interface KostRepositoryInterface {
        public function create_kost(array $data, $user_id);
        public function view_all();

        public function viewRentUser($id);

        public function viewDetailKost($id);

        public function update_kost(array $data);

        public function delete_kost($id);

        public function filter(array $data);

        public function verifikasi($id, $status);

        public function rent($id_kost,$id_user,array $data);

        public function updateRent($id_kost,array $data);
        public function view_kost($id);

        public function viewReservasi();

        public function filterReservarsi( array $data);

    
    }





?>