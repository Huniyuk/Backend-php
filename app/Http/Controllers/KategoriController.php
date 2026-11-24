<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use App\Services\Implementasi\KategoriService;
use App\Http\Requests\KategoriRequest;
use App\Helpers\ResponseHandler;
use App\Http\Resources\DetailkostResource;
use Throwable;

class KategoriController extends Controller
{

    protected $kategoriService;

    public function __construct(KategoriService $kategoriService) {

        $this->kategoriService = $kategoriService;


    }

    public function store(KategoriRequest $request) {
        
        try {

            $data_kategori = $this->kategoriService->tambah_kategori($request->validated());

            return ResponseHandler::success(
                "tambah kategori berhasil",
                $data_kategori

            );

        }catch(Throwable $e) {

            return ResponseHandler::error(
                $e->getMessage()

            );

        }
    }



    public function delete($id) {

        try {

            $data_kategori = $this->kategoriService->hapus_kategori($id);


            return ResponseHandler::success(

                "data kategori berhasil ditambahkan",
                $data_kategori

            );


        }catch (Throwable $e) {

            return ResponseHandler::error(

                'gagal menghapus kategori'

            );

        }


    }




    public function viewKategoriKost(FormRequest $request) {

        try {

            $data_kost = $this->kategoriService->lihat_kategoriKost($request->only([
                'nama_kategori'
            ]));

            
            return ResponseHandler::success(

                'ini bagian data kost berikut',
                DetailkostResource::collection($data_kost)
                

            );


        }catch (Throwable $e) {

            return ResponseHandler::error(

                    $e->getMessage()

            );

        }




    }

    //
}
