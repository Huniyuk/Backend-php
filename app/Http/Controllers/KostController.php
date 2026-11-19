<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Services\Implementasi\KostServices;
use App\Http\Resources\KostResource;
use App\Http\Requests\KostRequest;
use Throwable;

class KostController extends Controller
{

    protected $kostservices;

    public function __construct(KostServices $kostservices) {

        $this->kostservices = $kostservices;

    }


    public function store(KostRequest $request) {

        try {

            $data_kost = $this->kostservices->tambah_kost($request->validated());

            return ResponseHandler::success(
                "kost berhasil ditambahkan",

                new KostResource($data_kost)
            );

        }catch(Throwable $e) {

            return ResponseHandler::error(

                "kost gagal ditambahkan",

            );

        }

    }

    public function viewAll() {

    try {

        $data_semua_kost = $this->kostservices->lihat_semua();

        return ResponseHandler::success(

            "semua kost",
            KostResource::collection($data_semua_kost)

        );

    }catch (Throwable $e) {


        return ResponseHandler::error(
            "gagal melihat semua kost",
            

        );

    }

    }

    public function viewKost($id) {

        try {

            $data_kost = $this->kostservices->lihat_kost($id);

            return ResponseHandler::success(

                "data berhasil ditampilkan",
                new KostResource($data_kost)

            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                "gagal melihat data kost"

            );


        }

    }


    public function update(KostRequest $request) {

        try {

            $data_kost = $this->kostservices->ubah_kost($request->validated());


            return ResponseHandler::success(

                "berhasil mengubah kost",
                new KostResource($data_kost)
            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                'gagal mengubah kost'

            );

        }

    }


    public function delete($id) {

        try {
            $data_kost = $this->kostservices->hapus_kost($id);


            return ResponseHandler::success(

                "data kost berhasil dihapus",
                $data_kost

            );


        }catch (Throwable $e) {

            return ResponseHandler::error(

                "data kost gagal dihapus"

            );

        }

    }

    //
}
