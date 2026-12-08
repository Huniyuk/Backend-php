<?php

namespace App\Http\Controllers\Api\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\SendContactMessageRequest;
use App\Services\Contracts\ContactServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContactController extends Controller
{
    public function __construct(
        protected ContactServiceInterface $contactService
    ) {}

    public function store(SendContactMessageRequest $request): JsonResponse
    {
        try {
            $result = $this->contactService->sendContactMessage($request->validated());

            return $this->successResponse(
                $result,
                'Pesan berhasil dikirim! Tim HuniYuk akan segera menghubungi Anda.',
                200
            );
        } catch (Throwable $e) {
            Log::error('Gagal mengirim email kontak', [
                'error' => $e->getMessage(),
            ]);

            return $this->errorResponse(
                'Gagal mengirim pesan. Silakan coba lagi beberapa saat.',
                500
            );
        }
    }
}
