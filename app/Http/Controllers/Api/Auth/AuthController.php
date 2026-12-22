<?php

namespace App\Http\Controllers\Api\Auth;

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

    /**
     * @OA\Post(
     *     path="/auth/register",
     *     tags={"Auth"},
     *     summary="Registrasi akun penyewa baru",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/RegisterRequest")
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Registrasi berhasil, mengembalikan user dan token.",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", ref="#/components/schemas/UserResource"),
     *             @OA\Property(property="token", type="string")
     *         )
     *     ),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError")
     * )
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        return $this->successResponse([
            'user'  => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Registrasi berhasil.', 201);
    }

    /**
     * @OA\Post(
     *     path="/auth/login",
     *     tags={"Auth"},
     *     summary="Login pengguna",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/LoginRequest")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login berhasil (user + token) atau meminta verifikasi 2FA.",
     *         @OA\JsonContent(
     *             @OA\Property(property="user", ref="#/components/schemas/UserResource"),
     *             @OA\Property(property="token", type="string"),
     *             @OA\Property(property="requires_2fa", type="boolean"),
     *             @OA\Property(property="two_factor_token", type="string"),
     *             @OA\Property(property="expires_in_seconds", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Kredensial salah atau validasi gagal.")
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/auth/me",
     *     tags={"Auth"},
     *     summary="Profil pengguna yang sedang login",
     *     security={{"sanctum": {}}},
     *     @OA\Response(response=200, description="Data profil pengguna."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            new UserResource($request->user()),
            'Data profil pengguna.'
        );
    }

    /**
     * @OA\Post(
     *     path="/auth/logout",
     *     tags={"Auth"},
     *     summary="Logout dan cabut token",
     *     security={{"sanctum": {}}},
     *     @OA\Response(response=200, description="Logout berhasil, token dicabut."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->successResponse(null, 'Logout berhasil. Token telah dicabut.', 200, [], false);
    }

    /**
     * @OA\Put(
     *     path="/auth/change-password",
     *     tags={"Auth"},
     *     summary="Ubah kata sandi",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/ChangePasswordRequest")
     *     ),
     *     @OA\Response(response=200, description="Kata sandi berhasil diubah."),
     *     @OA\Response(response=422, description="Kata sandi saat ini salah atau validasi gagal."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword($request->user(), $request->validated());

        return $this->successResponse(null, 'Kata sandi berhasil diubah.', 200, [], false);
    }

    /**
     * @OA\Post(
     *     path="/auth/forgot-password",
     *     tags={"Auth"},
     *     summary="Kirim OTP reset kata sandi",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/ForgotPasswordRequest")
     *     ),
     *     @OA\Response(response=200, description="OTP dikirim ke email terdaftar."),
     *     @OA\Response(response=422, description="Validasi gagal.")
     * )
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->forgotPassword($request->validated('email'));

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    /**
     * @OA\Post(
     *     path="/auth/verify-reset-otp",
     *     tags={"Auth"},
     *     summary="Verifikasi OTP reset kata sandi",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/VerifyResetOtpRequest")
     *     ),
     *     @OA\Response(response=200, description="OTP valid."),
     *     @OA\Response(response=422, description="OTP salah atau kadaluarsa.")
     * )
     */
    public function verifyResetOtp(VerifyResetOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyResetOtp(
            $request->validated('email'),
            $request->validated('otp')
        );

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    /**
     * @OA\Post(
     *     path="/auth/reset-password",
     *     tags={"Auth"},
     *     summary="Reset kata sandi dengan OTP",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/ResetPasswordRequest")
     *     ),
     *     @OA\Response(response=200, description="Kata sandi berhasil direset."),
     *     @OA\Response(response=422, description="OTP tidak valid atau validasi gagal.")
     * )
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->authService->resetPassword($request->validated());

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    /**
     * @OA\Post(
     *     path="/auth/otp/send",
     *     tags={"Auth"},
     *     summary="Kirim OTP keamanan ke email",
     *     security={{"sanctum": {}}},
     *     @OA\Response(response=200, description="OTP keamanan dikirim."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
    public function sendSecurityOtp(Request $request): JsonResponse
    {
        $result = $this->authService->sendSecurityOtp($request->user());

        if ($result['status'] >= 400) {
            return $this->errorResponse($result['message'], $result['status']);
        }

        return $this->successResponse(null, $result['message'], $result['status'], [], false);
    }

    /**
     * @OA\Post(
     *     path="/auth/otp/verify",
     *     tags={"Auth"},
     *     summary="Verifikasi OTP keamanan",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(ref="#/components/schemas/VerifyOtpRequest")
     *     ),
     *     @OA\Response(response=200, description="OTP valid."),
     *     @OA\Response(response=422, description="OTP salah atau kadaluarsa."),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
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

    /**
     * @OA\Post(
     *     path="/auth/profile",
     *     tags={"Auth"},
     *     summary="Perbarui profil pengguna",
     *     description="Mendukung avatar berupa file (multipart) atau base64 data URI di field avatar.",
     *     security={{"sanctum": {}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="name", type="string"),
     *                 @OA\Property(property="email", type="string", format="email"),
     *                 @OA\Property(property="phone_number", type="string"),
     *                 @OA\Property(property="alamat_domisili", type="string"),
     *                 @OA\Property(property="avatar", type="string", format="binary"),
     *                 @OA\Property(property="remove_avatar", type="boolean")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Profil berhasil diperbarui."),
     *     @OA\Response(response=422, ref="#/components/responses/ValidationError"),
     *     @OA\Response(response=401, ref="#/components/responses/Unauthorized")
     * )
     */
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
