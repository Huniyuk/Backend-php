<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\UserResource;
use App\Services\Contracts\Auth\GoogleAuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        protected GoogleAuthServiceInterface $googleAuth
    ) {}

    public function redirect(): JsonResponse
    {
        if (!$this->googleAuth->isConfigured()) {
            return $this->errorResponse('Login Google belum dikonfigurasi pada server.', 503);
        }

        return $this->successResponse(
            ['url' => $this->googleAuth->redirectUrl()],
            'URL login Google berhasil dibuat.'
        );
    }

    public function callback(Request $request): RedirectResponse
    {
        $frontendUrl = $this->googleAuth->frontendCallbackUrl();

        if ($request->filled('error')) {
            return redirect()->away($this->withError($frontendUrl, $request->string('error')->toString()));
        }

        if (!$request->filled('code') || !$request->filled('state')) {
            return redirect()->away($this->withError($frontendUrl, 'missing_code'));
        }

        try {
            $code = $this->googleAuth->handleCallback(
                $request->string('code')->toString(),
                $request->string('state')->toString()
            );

            return redirect()->away($frontendUrl . '?' . http_build_query(['code' => $code]));
        } catch (Throwable $e) {
            Log::warning('Google OAuth callback gagal.', [
                'message' => $e->getMessage(),
            ]);

            return redirect()->away($this->withError($frontendUrl, 'google_failed'));
        }
    }

    public function exchange(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->googleAuth->exchangeCode($validated['code']);

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login Google berhasil.');
    }

    private function withError(string $url, string $error): string
    {
        return $url . (str_contains($url, '?') ? '&' : '?') . http_build_query(['error' => $error]);
    }
}
