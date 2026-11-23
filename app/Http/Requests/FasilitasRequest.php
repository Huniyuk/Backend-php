<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class FasilitasRequest extends FormRequest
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
            

        'nama_fasilitas' => 'required|string'

        
            //
        ];
    }

    public function messages(): array
    {

        return [

            'nama_fasilitas.required' => 'nama fasilitas harus diisi',
            'nama_fasilitas.string' => 'nama fasilitas harus berupa huruf'

        ];

    }
}
