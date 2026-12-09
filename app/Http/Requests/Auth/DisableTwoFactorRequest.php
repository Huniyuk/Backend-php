<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class DisableTwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'password'      => ['required', 'string'],
            'code'          => ['nullable', 'string', 'digits:6', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'required_without:code'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required'              => 'Password wajib diisi.',
            'code.digits'                    => 'Kode 2FA harus terdiri dari 6 digit angka.',
            'code.required_without'          => 'Kode 2FA atau kode pemulihan wajib diisi.',
            'recovery_code.required_without' => 'Kode 2FA atau kode pemulihan wajib diisi.',
        ];
    }
}
