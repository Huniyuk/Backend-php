<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Http\Requests\RentKostRequest;
use App\Http\Resources\DetailkostResource;
use App\Services\Implementasi\KostServices;
use App\Http\Resources\KostResource;
use App\Http\Requests\KostRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Client\Request;
use App\Http\Requests\VerifikasiRequest;
use Throwable;
use App\Http\Requests\UpdateStatus;
use App\Http\Resources\ReservarsiResource;


class KostController extends Controller
{

    protected $kostservices;

    public function __construct(KostServices $kostservices) {

        $this->kostservices = $kostservices;

    }


    public function store(KostRequest $request) {

        try {

            $user_id = $request->user()->id;

            $data_kost = $this->kostservices->tambah_kost($request->validated(), $user_id);

            return ResponseHandler::success(
                "kost berhasil ditambahkan",

                new KostResource($data_kost)
            );

        }catch(Throwable $e) {

            return ResponseHandler::error(

                $e->getMessage()

            );

        }

    }

    public function viewAll() {

    try {

        $data_semua_kost = $this->kostservices->lihat_semua();

        if (!$data_semua_kost) {

            return ResponseHandler::error(

                'maaf data kost masih belum tersedia'

            );

        }

        return ResponseHandler::success(

            "semua kost",
            KostResource::collection($data_semua_kost)

        );

    }catch (Throwable $e) {


        return ResponseHandler::error(
            $e->getMessage()
            

        );

    }

    }



    public function viewDetailAll() {


        
    try {

        $data_semua_kost = $this->kostservices->lihat_semua();

        return ResponseHandler::success(

            "semua kost",
            DetailkostResource::collection($data_semua_kost)

        );

    }catch (Throwable $e) {


        return ResponseHandler::error(
            "gagal melihat semua kost",
            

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


    public function filterKost(FormRequest $request) {

        try {

            $kost = $this->kostservices->filter_kost($request->only([

                'harga_min',
                'harga_max',
                'alamat',
                'nama_kategori'

            ]));


            return ResponseHandler::success(

                "data berhasil difilter",
                 KostResource::collection($kost)

            );


        }catch (Throwable $e) {

            return ResponseHandler::error(

                $e->getMessage()

            );

        }

    }


    public function viewDetailKost($id) {

        try {

            $data_kost = $this->kostservices->lihat_detailkost($id);

            return ResponseHandler::success(

                "data sudah ditampilkan",
                $data_kost

            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                "gagal menampilkan data"

            );

        }

    }


    public function updateStatus($id, VerifikasiRequest $request) {

        try {

            $data_kost = $this->kostservices->status_verifikasi($id, $request->validated()['status']);

            return ResponseHandler::success(

                "data kost sudah diverifikasi",
                $data_kost
            
            );


        }catch (Throwable $e) {


            return ResponseHandler::error(

                'gagal menverifikasi data kost'


            );

        }


    }


    public function rent($id,RentKostRequest $requestKost) {

        try {

            $data_user = $requestKost->user()->id;

            $data_kost = $this->kostservices->sewa_kost($id,$data_user,$requestKost->validated());


            return ResponseHandler::success(

                'kost berhasil disewa',
                $data_kost

            );


        }catch (Throwable $e) {


            return ResponseHandler::error(

                $e->getMessage()

            );

        }

    }


    public function updateRent($id,UpdateStatus $request) {

        try {

            $data_kost = $this->kostservices->ubah_status($id,$request->validated());


            return ResponseHandler::success(
                'sewa kost sudah diubah',
                $data_kost
            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                'gagal ubah sewa kost'

            );

        }

    }

    public function viewReservarsiAll() {

        try {

            $data_kost = $this->kostservices->lihat_reservarsi();


            return ResponseHandler::success(

                'data kost yang masih belum dibayar',

                ReservarsiResource::collection($data_kost)


            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                $e->getMessage()

            );

        }


    }


    public function filterReservarsi(FormRequest $request) {

        try {

            $data_kost = $this->kostservices->filter_reservarsi($request->only([

                'status'

            ]));

            return ResponseHandler::success(

                'data ada',
                 ReservarsiResource::collection($data_kost)

            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                $e->getMessage()

            );

        }

    }



 
    //
}
