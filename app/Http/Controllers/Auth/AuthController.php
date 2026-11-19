<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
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

        return response()->json([
            'message' => 'Registrasi berhasil.',
            'data'    => [
                'user'  => new UserResource($result['user']),
                'token' => $result['token'],
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        return response()->json([
            'message' => 'Login berhasil.',
            'data'    => [
                'user'  => new UserResource($result['user']),
                'token' => $result['token'],
            ],
        ], 200);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Data profil pengguna.',
            'data'    => new UserResource($request->user()),
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return response()->json([
            'message' => 'Logout berhasil. Token telah dicabut.',
        ], 200);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword($request->user(), $request->validated());

        return response()->json([
            'message' => 'Password berhasil diubah. Silakan login ulang.',
        ], 200);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->forgotPassword($request->validated('email'));

        return response()->json([
            'message' => $result['message'],
        ], $result['status']);
    }

    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyResetOtp(
            $request->validated('email'),
            $request->validated('otp')
        );

        return response()->json([
            'message' => $result['message'],
        ], $result['status']);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->resetPassword($request->validated());

        return response()->json([
            'message' => $result['message'],
        ], $result['status']);
    }

    public function sendSecurityOtp(Request $request): JsonResponse
    {
        $result = $this->authService->sendSecurityOtp($request->user());

        return response()->json([
            'message' => $result['message'],
        ], $result['status']);
    }

    public function verifySecurityOtp(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifySecurityOtp(
            $request->user(),
            $request->validated('otp')
        );

        return response()->json([
            'message'            => $result['message'],
            'expires_in_minutes' => $result['expires_in_minutes'],
        ], $result['status']);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile(
            $request->user(),
            $request->validated(),
            $request->file('avatar')
        );

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data'    => new UserResource($user),
        ], 200);
    }
}
