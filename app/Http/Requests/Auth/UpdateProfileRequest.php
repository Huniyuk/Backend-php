<?php

namespace App\Http\Requests\Auth;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name'         => ['sometimes', 'required', 'string', 'max:255'],
            'email'        => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()?->id)],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'avatar'       => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];

        if ($this->user()?->hasRole(RoleName::OWNER_KOS)) {
            $rules['nama_kos'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama wajib diisi.',
            'name.max'       => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Alamat email sudah digunakan oleh akun lain.',
            'avatar.image'   => 'Foto profil harus berupa file gambar.',
            'avatar.mimes'   => 'Format gambar yang diperbolehkan: jpeg, png, jpg, webp.',
            'avatar.max'     => 'Ukuran foto profil maksimal 2MB.',
            'nama_kos.max'   => 'Nama kos maksimal 255 karakter.',
        ];
    }
}
