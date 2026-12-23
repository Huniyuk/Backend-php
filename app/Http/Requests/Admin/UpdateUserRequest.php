<?php

namespace App\Http\Requests\Admin;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
    }

    public function rules(): array
    {
        $userParam = $this->route('user');
        $userId = $userParam instanceof User ? $userParam->id : $userParam;

        return [
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'email'        => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password'     => ['nullable', 'string', 'min:8'],
            'role'         => ['sometimes', 'required', 'string', Rule::in(RoleName::values())],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'avatar'       => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'nama_kos'     => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Email sudah terdaftar pada pengguna lain.',
            'password.min'   => 'Password minimal harus 8 karakter.',
            'role.required'  => 'Role pengguna wajib dipilih.',
            'role.in'        => 'Role yang dipilih tidak valid. Pilihan: ' . implode(', ', RoleName::values()),
            'avatar.image'   => 'Foto profil harus berupa file gambar.',
            'avatar.mimes'   => 'Format gambar yang diperbolehkan: jpeg, png, jpg, webp.',
            'avatar.max'     => 'Ukuran foto profil maksimal 2MB.',
        ];
    }
}
