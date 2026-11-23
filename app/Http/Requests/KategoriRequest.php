<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KategoriRequest extends FormRequest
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

            'nama_kategori' => 'required|string',
            'deskripsi' => 'required|string'

            //
        ];
    }

    public function messages(): array {


        return [

            'nama_kategori.required' => 'nama harus diisi',
            'nama_kategori.string' => 'nama haris berupa huruf',
            'deskripsi.required' => 'deskirpsi harus diisi',
            'deskripsi.string' => 'deskripsi harus berupa huruf'

        ];

    }
}
