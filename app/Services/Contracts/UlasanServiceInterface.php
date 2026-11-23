<?php


    namespace App\Services\Contracts;

    Interface UlasanServiceInterface {

        public function tambah_ulasan(array $data, $user_id);

        public function lihat_semua_ulasan();

        public function hapus($id,$user_id);

        public function update($id,$user_id,array $data);

    }







?>