<?php

    namespace App\Services\Implementasi;


    use App\Repositories\Contracts\KostRepositoryInterface;
    use App\Services\Contracts\KostServicesInterface;
    use App\Repositories\Contracts\KategoriRepositoryInterface;

    class KostServices implements KostServicesInterface {

        protected $kostRepository;


        protected $kategoriRepository;


        public function __construct(KostRepositoryInterface $kostRepository, KategoriRepositoryInterface $kategoriRepository) {

            $this->kostRepository = $kostRepository;
            $this->kategoriRepository = $kategoriRepository;
        }

        public function tambah_kost(array $data) {

            return $this->kostRepository->create_kost($data);
            
        }

        public function lihat_semua() {

            return $this->kostRepository->view_all();

        }


        public function ubah_kost(array $data) {

            if (!empty($data['nama_kategori'])) {
                $data_kategori = $this->kategoriRepository->viewKategoriByname($data['nama_kategori']);
                if ($data_kategori) {
                    $data['kategori_id'] = $data_kategori->kategori_id;
                }
            }

            return $this->kostRepository->update_kost($data);

        }


        public function hapus_kost($id) {

            return $this->kostRepository->delete_kost($id);

        }

        public function filter_kost(array $data) {
            

            return $this->kostRepository->filter($data);

        }

        public function lihat_detailkost($id) {

            return $this->kostRepository->viewDetailKost($id);

        }

    }













?>