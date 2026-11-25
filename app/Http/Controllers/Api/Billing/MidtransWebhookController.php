<?php

namespace App\Http\Controllers\Api\Billing;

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
        $result = $this->tagihanService->handleWebhook($request->all());

        return $this->successResponse($result, $result['message']);
    }
}
