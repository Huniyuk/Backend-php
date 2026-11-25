<?php

    namespace App\Services\Implementasi;


    use App\Services\Contracts\InformasiServiceInterface;
    use App\Repositories\Contracts\InformasiRepositoryInterface;


    class InformasiService implements InformasiServiceInterface {


        protected $informasiRepository;

        public function __construct(InformasiRepositoryInterface $informasiRepository) {

            $this->informasiRepository = $informasiRepository;

        }


        public function tambah_informasi(array $data) {


            return $this->informasiRepository->store($data);


        }

        public function edit_informasi($id, array $data) {


            return $this->informasiRepository->update($id,$data);

        }

        public function hapus_informasi($id) {

            return $this->informasiRepository->delete($id);

        }

        public function lihat_informasi($id) {


            return $this->informasiRepository->index($id);

        }

        public function lihat_semua() {


            return $this->informasiRepository->viewAll();
        }
 
    }












?>