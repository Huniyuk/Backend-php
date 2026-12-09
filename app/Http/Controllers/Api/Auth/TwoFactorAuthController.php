<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConfirmTwoFactorRequest;
use App\Http\Requests\Auth\DisableTwoFactorRequest;
use App\Http\Requests\Auth\RegenerateRecoveryCodesRequest;
use App\Http\Requests\Auth\VerifyTwoFactorLoginRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\Contracts\Auth\TwoFactorAuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorAuthController extends Controller
{
    public function __construct(
        protected TwoFactorAuthServiceInterface $twoFactorAuth
    ) {}

    public function setup(Request $request): JsonResponse
    {
        $data = $this->twoFactorAuth->setup($request->user());

        return $this->successResponse(
            $data,
            'Setup 2FA berhasil dibuat. Silakan scan QR code dan konfirmasi kode 6 digit.'
        );
    }

    public function confirm(ConfirmTwoFactorRequest $request): JsonResponse
    {
        $data = $this->twoFactorAuth->confirm(
            $request->user(),
            $request->validated('code')
        );

        return $this->successResponse(
            $data,
            'Autentikasi dua faktor (2FA) berhasil diaktifkan. Simpan kode pemulihan Anda dengan aman.'
        );
    }

    public function verifyLogin(VerifyTwoFactorLoginRequest $request): JsonResponse
    {
        $result = $this->twoFactorAuth->verifyLoginChallenge(
            $request->validated('two_factor_token'),
            $request->validated('code'),
            $request->validated('recovery_code')
        );

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Verifikasi 2FA berhasil. Login berhasil.');
    }

    public function disable(DisableTwoFactorRequest $request): JsonResponse
    {
        $this->twoFactorAuth->disable(
            $request->user(),
            $request->validated('password'),
            $request->validated('code'),
            $request->validated('recovery_code')
        );

        return $this->successResponse(
            null,
            'Autentikasi dua faktor (2FA) berhasil dinonaktifkan.',
            200,
            [],
            false
        );
    }

    public function regenerateRecoveryCodes(RegenerateRecoveryCodesRequest $request): JsonResponse
    {
        $data = $this->twoFactorAuth->regenerateRecoveryCodes(
            $request->user(),
            $request->validated('password')
        );

        return $this->successResponse(
            $data,
            'Kode pemulihan 2FA baru berhasil dibuat.'
        );
    }
}
