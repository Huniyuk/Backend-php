<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="HuniYuk API",
 *     description="Dokumentasi API HuniYuk (Laravel). Endpoint yang dilindungi memakai bearer token Sanctum: kirim header Authorization: Bearer <token>."
 * )
 * @OA\Server(url="/api", description="API HuniYuk (prefix /api)")
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Sanctum token",
 *     description="Token dari endpoint /auth/login."
 * )
 * @OA\Tag(name="Auth", description="Registrasi, login, profil, dan keamanan akun")
 * @OA\Tag(name="Owner Wallet", description="Dompet owner, mutasi saldo, dan pencairan dana")
 * @OA\Tag(name="Admin Payout", description="Pengelolaan pencairan dana owner dan rekap pendapatan")
 */
class ApiInfo
{
}
