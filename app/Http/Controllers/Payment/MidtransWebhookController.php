<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __construct(
        protected TagihanSewaServiceInterface $tagihanService
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        $result = $this->tagihanService->handleWebhook($payload);

        return response()->json([
            'status'  => 'ok',
            'message' => $result['message'],
            'data'    => $result,
        ], 200);
    }
}
