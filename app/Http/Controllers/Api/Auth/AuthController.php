<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterOwnerRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Requests\Auth\VerifyResetOtpRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\Contracts\Auth\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        protected AuthServiceInterface $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Registrasi berhasil.', 201);
    }

    public function registerOwner(RegisterOwnerRequest $request): JsonResponse
    {
        $result = $this->authService->registerOwner($request->validated());

        return $this->successResponse([
            'user'              => new UserResource($result['user']),
            'requires_approval' => true,
        ], 'Pendaftaran pemilik kos berhasil dikirim dan menunggu persetujuan admin.', 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (!empty($result['requires_2fa'])) {
            return $this->successResponse([
                'requires_2fa'       => true,
                'two_factor_token'   => $result['two_factor_token'],
                'expires_in_seconds' => $result['expires_in_seconds'],
            ], 'Verifikasi 2FA diperlukan untuk melanjutkan login.');
        }

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            new UserResource($request->user()),
            'Data profil pengguna.'
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->successResponse(null, 'Logout berhasil. Token telah dicabut.', 200, [], false);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword($request->user(), $request->validated());

        return $this->successResponse(null, 'Kata sandi berhasil diubah.', 200, [], false);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->forgotPassword($request->validated('email'));

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyResetOtp(
            $request->validated('email'),
            $request->validated('otp')
        );

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->resetPassword($request->validated());

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    public function sendSecurityOtp(Request $request): JsonResponse
    {
        $result = $this->authService->sendSecurityOtp($request->user());

        if ($result['status'] >= 400) {
            return $this->errorResponse($result['message'], $result['status']);
        }

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    public function verifySecurityOtp(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifySecurityOtp(
            $request->user(),
            $request->validated('otp')
        );

        return $this->successResponse(
            ['expires_in_minutes' => $result['expires_in_minutes']],
            $result['message'],
            $result['status']
        );
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile(
            $request->user(),
            $request->validated(),
            $request->resolveAvatarFile()
        );

        return $this->successResponse(new UserResource($user), 'Profil berhasil diperbarui.');
    }
}
