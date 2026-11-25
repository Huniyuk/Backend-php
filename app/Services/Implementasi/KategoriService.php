<?php

    namespace App\Services\Implementasi;

    use App\Services\Contracts\KategoriServiceInterface;
    use App\Repositories\Contracts\KategoriRepositoryInterface;

    class KategoriService implements KategoriServiceInterface {

    protected $kategoriRepository;


    public function __construct(KategoriRepositoryInterface $kategoriRepository) {

        $this->kategoriRepository = $kategoriRepository;

    }

    public function tambah_kategori(array $data) {


        return $this->kategoriRepository->create_kategori($data);

        
    }

    public function lihat_kategoriKost($data) {

        $data = $this->kategoriRepository->viewKategoriKost($data);

        if ($data->isEmpty()) {

            throw new \Exception('kost masih belum ada');

        }

        return $data;

    }



    public function hapus_kategori($id) {


        return $this->kategoriRepository->delete($id);

    }




    }








?>