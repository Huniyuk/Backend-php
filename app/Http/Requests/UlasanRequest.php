<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UlasanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            'nama_kost' => 'required|string',
            'rating' => 'required|integer',
            'komentar' => 'required|string'

            //
        ];
    }

    public function messages(): array
    {

        return [

            'nama_kost.required' => 'nama_kost harus diisi',
            'nama_kost.string' => 'nama kost harus berupa huruf',
            'rating.required' => 'rating harus diisi',
            'rating.integer' => 'rating harus berupa angka',
            'komentar.required' => 'komentar harus diisi',
            'komentar.string' => 'komentar harus berupa huruf'

        ];

    }
}
