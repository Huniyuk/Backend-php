<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use Illuminate\Http\Request;

use App\Http\Resources\InformasiKostResource;

use App\Http\Requests\InformasiRequest;
use App\Services\Implementasi\InformasiService;
use Throwable;

class InformasiController extends Controller
{
    protected $informasiService;

    public function __construct(InformasiService $informasiService) {

        $this->informasiService = $informasiService;

    }


    public function store(InformasiRequest $request) {

        try {

            $data_informasi = $this->informasiService->tambah_informasi($request->validated());

            return ResponseHandler::success(

                "berhasil menambahkan informasi",
                $data_informasi

            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                "gagal menambahkan informasi"

            );

        }

    }


    public function update($id,InformasiRequest $request) {


        try {


            $data_informasi = $this->informasiService->edit_informasi($id,$request->validated());


            return ResponseHandler::success(

                "data informasi berhasil diubah",

                $data_informasi


            );

        }catch (Throwable $e) {


            return ResponseHandler::error(

                "data gagal diubah"

            );

        }

    }

    public function delete($id) {

        try {


            $data_informasi = $this->informasiService->hapus_informasi($id);


            return ResponseHandler::success(

                "data informasi berhasil dihapus",
                $data_informasi

            
            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                'gagal menghapus data informasi'

            );

        }


    }

    public function index($id) {

        try {

            $data_informasi = $this->informasiService->lihat_informasi($id);


            return ResponseHandler::success(

                'data berhasil ditampilkan',
                $data_informasi

            );


        }catch (Throwable $e) {


            return ResponseHandler::error(

                'data gagal ditampilkan'

            );

        }

    }


    public function indexAll() {

        try {

            $data_kost = $this->informasiService->lihat_semua();


            return ResponseHandler::success(
                
                "berhasil menampilkan data informasi",
                InformasiKostResource::collection($data_kost)
            );


        }catch (Throwable $e) {


            return ResponseHandler::error(


                $e->getMessage()


            );

        }


    }
    


    //
}
