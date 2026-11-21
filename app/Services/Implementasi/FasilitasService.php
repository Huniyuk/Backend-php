<?php

    namespace App\Services\Implementasi;


    use App\Services\Contracts\FasilitasServiceInterface;

    use App\Repositories\Contracts\FasilitasRepositoryInterface;


    class FasilitasService implements FasilitasServiceInterface {

        protected $fasilitasRepository;


        public function __construct(FasilitasRepositoryInterface $fasilitasRepository) {

            $this->fasilitasRepository = $fasilitasRepository; 

        }

        
        public function tambah_fasilitas(array $data) {


           return $this->fasilitasRepository->add_fasilitas($data);
             

        }




    }









?>