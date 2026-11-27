<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RentKostRequest extends FormRequest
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
            'kamar_id'        => ['nullable', 'uuid', 'exists:kamar,kamar_id'],
            'tanggal_masuk'   => ['required', 'date_format:d/m/Y'],
            'durasi_bulan'    => ['required', 'integer', 'min:1'],
            'jumlah_penghuni' => ['nullable', 'integer', 'min:1', 'max:10'],
            'nama_penghuni'   => ['nullable', 'array'],
            'nama_penghuni.*' => ['string', 'max:120'],
        ];
    }

    public function messages(): array {

    return [

        'tanggal_masuk.required' => 'tanggal masuk harus diisi',
        'tanggal_masuk.date_format' => 'format tanggal masuk salah',

        'durasi_bulan.required' => 'durasi bulan harus diisi',
        'durasi_bulan.integer' => 'durasi bulan harus berupa angka'

    ];

    }
}
