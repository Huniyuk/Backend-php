<?php

namespace App\Traits;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Format response sukses standar sesuai SOP API HuniYuk.
     */
    protected function successResponse(
        mixed $data = null,
        string $message = 'Berhasil.',
        int $code = 200,
        array $extra = [],
        bool $includeData = true
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        if ($includeData) {
            $payload['data'] = $data;
        }

        foreach ($extra as $key => $value) {
            $payload[$key] = $value;
        }

        return response()->json($payload, $code);
    }

    /**
     * Format response sukses dengan pagination metadata standar.
     */
    protected function paginatedResponse(
        LengthAwarePaginator $paginator,
        mixed $data,
        string $message = 'Daftar data berhasil dimuat.',
        array $extra = [],
        int $code = 200
    ): JsonResponse {
        $payload = [
            'success' => true,
            'message' => $message,
        ];

        foreach ($extra as $key => $value) {
            $payload[$key] = $value;
        }

        $paginationMeta = [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'has_more'     => $paginator->hasMorePages(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
        ];

        $payload['data'] = $data;
        $payload['meta'] = $paginationMeta;
        $payload['pagination'] = $paginationMeta;
        $payload['links'] = [
            'first' => $paginator->url(1),
            'last'  => $paginator->url($paginator->lastPage()),
            'prev'  => $paginator->previousPageUrl(),
            'next'  => $paginator->nextPageUrl(),
        ];

        return response()->json($payload, $code);
    }

    /**
     * Format response error standar sesuai SOP API HuniYuk.
     */
    protected function errorResponse(
        string $message = 'Terjadi kesalahan.',
        int $code = 400,
        mixed $errors = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if (!is_null($errors)) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $code);
    }
}
