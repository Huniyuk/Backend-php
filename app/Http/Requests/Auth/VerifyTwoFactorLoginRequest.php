<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTwoFactorLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'two_factor_token' => ['required', 'string'],
            'code'             => ['nullable', 'string', 'digits:6', 'required_without:recovery_code'],
            'recovery_code'    => ['nullable', 'string', 'required_without:code'],
        ];
    }

    public function messages(): array
    {
        return [
            'two_factor_token.required'      => 'Token verifikasi 2FA wajib diisi.',
            'code.digits'                    => 'Kode 2FA harus terdiri dari 6 digit angka.',
            'code.required_without'          => 'Kode 2FA atau kode pemulihan wajib diisi.',
            'recovery_code.required_without' => 'Kode 2FA atau kode pemulihan wajib diisi.',
        ];
    }
}
