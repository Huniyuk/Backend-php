<?php


    namespace App\Services\Implementasi;

    use App\Repositories\Contracts\UlasanRepositoryInterface;
    use App\Services\Contracts\UlasanServiceInterface;


    class UlasanService implements UlasanServiceInterface {

        protected $UlasanRepository;


        public function __construct(UlasanRepositoryInterface $UlasanRepository) {

            $this->UlasanRepository = $UlasanRepository;

        }


        public function tambah_ulasan(array $data,$user_id) {

            return $this->UlasanRepository->addUlasan($data,$user_id);

        }

        public function lihat_semua_ulasan() {

            return $this->UlasanRepository->viewAll();

        }

        public function hapus($id, $user_id) {


            return $this->UlasanRepository->delete($id,$user_id);

        }

        public function update($id, $user_id, array $data) {


            return $this->UlasanRepository->update($id,$user_id,$data);

        }

    }








?>