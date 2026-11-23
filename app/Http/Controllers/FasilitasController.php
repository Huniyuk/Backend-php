<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Helpers\ResponseHandler;

use App\Services\Implementasi\FasilitasService;
use App\Http\Requests\FasilitasRequest;

use Throwable;

class FasilitasController extends Controller
{

    protected $fasilitasKategori;

    public function __construct(FasilitasService $fasilitasKategori) {

        $this->fasilitasKategori = $fasilitasKategori;

    }


    public function store(FasilitasRequest $fasilitasKategori) {

        try {

            $data_fasilitas = $this->fasilitasKategori->tambah_fasilitas($fasilitasKategori->validated());

            return ResponseHandler::success(

                "fasilitas berhasil ditambahkan",
                $data_fasilitas

            );

        }catch (Throwable $e) {

            return ResponseHandler::error(

               $e->getMessage()

            );

        }

    }
    //
}
