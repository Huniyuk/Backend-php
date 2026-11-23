<?php

    namespace App\Repositories\Contracts;

    interface UlasanRepositoryInterface {

        public function addUlasan(array $data,$user_id);

        public function viewAll();

        public function delete($id,$user_id);

        public function update($id,$user_id, array $data);


    }








?>