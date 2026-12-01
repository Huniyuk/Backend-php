<?php

    namespace App\Services\Contracts;


    interface KostServicesInterface {

        public function tambah_kost(array $data, $user_id);

        public function lihat_semua();

        public function hapus_kost($id);

        public function filter_kost(array $data);


        public function lihat_detailkost($id);

        public function status_verifikasi($id, $status);

        public function sewa_kost($kost_id,$user_id,array $data);

        public function ubah_status($kost_id, array $data);

        public function lihat_reservarsi();

        public function filter_reservarsi(array $data);

    }











?>