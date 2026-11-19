<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementasi\KategoriService;
use App\Http\Requests\KategoriRequest;
use App\Helpers\ResponseHandler;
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
                "gagal menambahkan kategori"

            );

        }



    }
    //
}
