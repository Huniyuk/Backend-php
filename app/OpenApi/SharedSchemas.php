<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Schema dan response yang dipakai ulang di banyak endpoint.
 *
 * @OA\Schema(
 *     schema="PaginationMeta",
 *     type="object",
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="last_page", type="integer", example=3),
 *     @OA\Property(property="per_page", type="integer", example=15),
 *     @OA\Property(property="total", type="integer", example=42),
 *     @OA\Property(property="has_more", type="boolean", example=true),
 *     @OA\Property(property="from", type="integer", nullable=true, example=1),
 *     @OA\Property(property="to", type="integer", nullable=true, example=15)
 * )
 * @OA\Schema(
 *     schema="ValidationError",
 *     type="object",
 *     @OA\Property(property="message", type="string", example="The email field is required."),
 *     @OA\Property(property="errors", type="object", description="Map field ke daftar pesan error.")
 * )
 * @OA\Response(response="Unauthorized", description="Belum login atau token tidak valid.")
 * @OA\Response(response="Forbidden", description="Tidak memiliki hak akses.")
 * @OA\Response(response="NotFound", description="Data tidak ditemukan.")
 * @OA\Response(
 *     response="ValidationError",
 *     description="Validasi gagal.",
 *     @OA\JsonContent(ref="#/components/schemas/ValidationError")
 * )
 */
class SharedSchemas
{
}
