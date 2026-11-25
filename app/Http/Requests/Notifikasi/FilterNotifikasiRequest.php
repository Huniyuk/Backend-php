<?php

namespace App\Http\Requests\Notifikasi;

use App\Enums\KategoriNotifikasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterNotifikasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'kategori'      => ['nullable', 'string', Rule::in(KategoriNotifikasi::values())],
            'status'        => ['nullable', 'string', Rule::in(['semua', 'belum_dibaca', 'sudah_dibaca'])],
            'rentang_waktu' => ['nullable', 'string', Rule::in(['hari_ini', '7_hari', '30_hari', 'semua'])],
            'search'        => ['nullable', 'string', 'max:100'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'          => ['nullable', 'integer', 'min:1'],
            'user_id'       => ['nullable', 'string'],
            'role'          => ['nullable', 'string'],
        ];
    }
}
