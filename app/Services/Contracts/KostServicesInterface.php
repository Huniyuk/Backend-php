<?php

    namespace App\Services\Contracts;


    interface KostServicesInterface {

        public function tambah_kost(array $data);

        public function lihat_semua();

        public function hapus_kost($id);

        public function filter_kost(array $data);


        public function lihat_detailkost($id);

        public function status_verifikasi($id, $status);

    }











?>