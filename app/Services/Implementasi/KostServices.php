<?php

    namespace App\Services\Implementasi;


    use App\Helpers\ResponseHandler;
    use App\Repositories\Contracts\KostRepositoryInterface;
    use App\Services\Contracts\KostServicesInterface;
    use App\Repositories\Interfaces\KategoriRepositoryInterface;
    use App\Helpers;
    use Carbon\Carbon;


    class KostServices implements KostServicesInterface {

        protected $kostRepository;


        protected $kategoriRepository;


        public function __construct(KostRepositoryInterface $kostRepository, KategoriRepositoryInterface $kategoriRepository) {

            $this->kostRepository = $kostRepository;
            $this->kategoriRepository = $kategoriRepository;
        }

        public function tambah_kost(array $data, $user_id) {

            return $this->kostRepository->create_kost($data, $user_id);
            
        }

        public function lihat_semua() {
            
            $data_kost = $this->kostRepository->view_all();

            $kost_verifikasi = $data_kost->where(

                'status_verifikasi',
                'terverifikasi'

            )->values();

            if ($kost_verifikasi->isEmpty()) {

                return null;
            }


            return $kost_verifikasi;


        }


        public function lihat_kost_user($id) {

            return $this->kostRepository->view_kost($id);

        }


        public function ubah_kost(array $data) {

            if (!empty($data['nama_kategori'])) {
                $data_kategori = $this->kategoriRepository->findByName($data['nama_kategori']);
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

            $data_kost = $this->kostRepository->viewDetailKost($id);

            if ($data_kost->status_verifikasi != 'terverifikasi') {

                return ResponseHandler::error(
                    'maaf data kost masih belum ada'
                );

            }


            return $data_kost;

        }

        public function status_verifikasi($id, $status) {


            return $this->kostRepository->verifikasi($id,$status);

        }


        public function sewa_kost($kost_id, $user_id, array $data) {

            $tanggal_masuk = Carbon::createFromFormat(

                'd/m/Y',
                $data['tanggal_masuk']

            );

            $tanggal_keluar = $tanggal_masuk->copy()->addMonthsNoOverflow($data['durasi_bulan']);

            $data['tanggal_masuk'] = $tanggal_masuk->format('Y-m-d');
            $data['tanggal_keluar'] = $tanggal_keluar->format('Y-m-d');




            $data_user = $this->kostRepository->viewRentUser($user_id);

            if ($data_user->isEmpty()) {
                
                return $this->kostRepository->rent($kost_id,$user_id,$data);

            }

            if ($data_user) {

                throw new \Exception(

                    'gagal menyewa kost, karena Anda sudah memiliki kost'

                );

            }

            return $this->kostRepository->rent($kost_id,$user_id,$data);

        }


        public function ubah_status($kost_id, array $data) {

            return $this->kostRepository->updateRent($kost_id,$data);

        }


        public function lihat_reservarsi() {

            return $this->kostRepository->viewReservasi();

        }

        public function filter_reservarsi(array $data) {

            return $this->kostRepository->filterReservarsi($data);

        }

    }













?>