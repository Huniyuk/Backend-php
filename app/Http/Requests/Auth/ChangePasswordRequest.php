<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="ChangePasswordRequest",
 *     required={"current_password", "password", "password_confirmation"},
 *     @OA\Property(property="current_password", type="string", format="password"),
 *     @OA\Property(property="password", type="string", format="password", minLength=8),
 *     @OA\Property(property="password_confirmation", type="string", format="password")
 * )
 */
class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password'         => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required'     => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required'             => 'Password baru wajib diisi.',
            'password.min'                  => 'Password baru minimal harus 8 karakter.',
            'password.confirmed'            => 'Konfirmasi password baru tidak cocok.',
            'password.different'            => 'Password baru harus berbeda dari kata sandi saat ini.',
        ];
    }
}
