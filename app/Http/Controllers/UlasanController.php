<?php

namespace App\Http\Controllers;

use App\Http\Requests\UlasanRequest;
use Illuminate\Http\Request;
use App\Services\Implementasi\UlasanService;
use App\Helpers\ResponseHandler;
use App\Http\Resources\UlasanResource;
use Throwable;

class UlasanController extends Controller
{

    protected $UlasanService;

    public function __construct(UlasanService $UlasanService) {

        $this->UlasanService = $UlasanService;

    }

    public function store(UlasanRequest $ulasanRequest) {

        try {

            $user_id = $ulasanRequest->user()->id;


            $data_ulasan = $this->UlasanService->tambah_ulasan($ulasanRequest->validated(),$user_id);

            return ResponseHandler::success(

                'ulasan berhasil dikirim',
                new UlasanResource($data_ulasan)

            );
 
        }catch (Throwable $e) {


            return ResponseHandler::error(

                $e->getMessage()

            );

        }

    }

    public function viewAll() {

        try {

            $data_ulasan = $this->UlasanService->lihat_semua_ulasan();

            return ResponseHandler::success(

                'berhasil ditampilkan',
                UlasanResource::collection($data_ulasan)

            );

        }catch(Throwable $e) {

            return ResponseHandler::error(

                'data gagal ditampilkan'

            );

        }

    }

    public function destroy($id,Request $request) {



        try {

            $data_user = $request->user()->id;

            $data_ulasan = $this->UlasanService->hapus($id,$data_user);

            return ResponseHandler::success(

                'ulasan anda berhasil dihapus',

                new UlasanResource($data_ulasan)


            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

                "gagal menghapus ulasan"

            );

        }

    }

    public function update($id,Request $request,UlasanRequest $ulasanRequest) {


        try {

            $data_user = $request->user()->id;

            $data_ulasan = $this->UlasanService->update($id,$data_user,$ulasanRequest->validated());

            return ResponseHandler::success(

                'berhasil mengubah ulasan',
                new UlasanResource($data_ulasan)

            );


        }catch (Throwable $e) {


            return ResponseHandler::error(

               $e->getMessage()

            );

        }



    }


    //
}
