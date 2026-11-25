<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterKostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'harga_min'     => ['nullable', 'integer', 'min:0'],
            'harga_max'     => ['nullable', 'integer', 'min:0'],
            'alamat'        => ['nullable', 'string', 'max:255'],
            'nama_kategori' => ['nullable', 'string', 'max:100'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
