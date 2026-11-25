<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InformasiRequest extends FormRequest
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

            'informasi' => 'required|string',
            'nama_kost' => 'required|string'
            //
        ];
    }


    public function messages(): array
    {

        return [

            'informasi.required' => "informasi harus diisi",
            'informasi.string' => 'informasi harus berupa huruf',

            'nama_kost.required' => 'nama kost harus diisi',
            'nama_kost.string' => 'nama kost harus berupa huruf'

        ];

    }
}
