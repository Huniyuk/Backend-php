<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="ConfirmTwoFactorRequest",
 *     required={"code"},
 *     @OA\Property(property="code", type="string", minLength=6, maxLength=6, example="123456")
 * )
 */
class ConfirmTwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode 2FA wajib diisi.',
            'code.digits'   => 'Kode 2FA harus terdiri dari 6 digit angka.',
        ];
    }
}
