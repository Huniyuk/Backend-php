<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterOwnerRequest extends FormRequest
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
        return [
            // Tahap 1: Akun & Profil Pemilik
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone_number'    => ['required', 'string', 'max:25'],
            'alamat_domisili' => ['nullable', 'string', 'max:500'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],

            // Tahap 2: Informasi Kos
            'nama_kost'       => ['required', 'string', 'max:255'],
            'alamat'          => ['required', 'string', 'max:500'],
            'jumlah_kamar'    => ['required', 'integer', 'min:1', 'max:1000'],
            'harga'           => ['required', 'integer', 'min:0'],
            'nama_kategori'   => ['nullable', 'string', 'max:100'],
            'deskripsi'       => ['nullable', 'string', 'max:2000'],

            // Tahap 3: Titik Peta
            'latitude'        => ['required', 'numeric', 'between:-90,90'],
            'longitude'       => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'Nama lengkap wajib diisi.',
            'email.required'         => 'Email wajib diisi.',
            'email.email'            => 'Format email tidak valid.',
            'email.unique'           => 'Email sudah terdaftar.',
            'phone_number.required'  => 'Nomor HP / WhatsApp wajib diisi.',
            'password.required'      => 'Password wajib diisi.',
            'password.min'           => 'Password minimal harus 8 karakter.',
            'password.confirmed'     => 'Konfirmasi password tidak cocok.',
            'nama_kost.required'     => 'Nama kos wajib diisi.',
            'alamat.required'        => 'Alamat kos wajib diisi.',
            'jumlah_kamar.required'  => 'Jumlah kamar wajib diisi.',
            'jumlah_kamar.integer'   => 'Jumlah kamar harus berupa angka.',
            'jumlah_kamar.min'       => 'Jumlah kamar minimal 1.',
            'harga.required'         => 'Harga sewa per bulan wajib diisi.',
            'harga.integer'          => 'Harga sewa harus berupa angka.',
            'latitude.required'      => 'Titik lokasi peta (latitude) wajib dipilih.',
            'longitude.required'     => 'Titik lokasi peta (longitude) wajib dipilih.',
        ];
    }
}
