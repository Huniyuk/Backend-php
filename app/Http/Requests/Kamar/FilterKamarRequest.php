<?php

namespace App\Http\Requests\Kamar;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterKamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kost_id'       => ['nullable', 'uuid'],
            'lantai'        => ['nullable', 'string', 'max:30'],
            'tipe_kamar'    => ['nullable', 'string', 'max:60'],
            'status_kamar'  => ['nullable', Rule::in(['tersedia', 'terisi', 'maintenance'])],
            'harga_min'     => ['nullable', 'integer', 'min:0'],
            'harga_max'     => ['nullable', 'integer', 'min:0'],
            'kapasitas_min' => ['nullable', 'integer', 'min:1', 'max:10'],
            'fasilitas'     => ['nullable', 'string', 'max:100'],
            'search'        => ['nullable', 'string', 'max:100'],
            'ada_tiket'     => ['nullable', 'boolean'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
