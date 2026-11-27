<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class PerpanjangSewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'durasi_bulan'    => ['required', 'integer', 'min:1', 'max:24'],
            'jumlah_penghuni' => ['nullable', 'integer', 'min:1', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'durasi_bulan.required' => 'Durasi perpanjangan sewa (bulan) wajib diisi.',
            'durasi_bulan.integer'  => 'Durasi perpanjangan sewa harus berupa angka.',
            'durasi_bulan.min'      => 'Durasi perpanjangan sewa minimal 1 bulan.',
            'durasi_bulan.max'      => 'Durasi perpanjangan sewa maksimal 24 bulan.',
        ];
    }
}
