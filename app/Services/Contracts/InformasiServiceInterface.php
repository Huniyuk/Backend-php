<?php

    namespace App\Services\Contracts;

    
    interface InformasiServiceInterface {

        public function tambah_informasi(array $data);
        public function edit_informasi($id,array $data);

        public function hapus_informasi($id);

        public function lihat_informasi($id);

        public function lihat_semua();


    }












?>