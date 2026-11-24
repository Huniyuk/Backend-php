<?php

namespace App\Http\Requests\Tagihan;

use App\Enums\MetodePembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'metode_pembayaran' => ['required', 'string', Rule::in(MetodePembayaran::values())],
        ];
    }

    public function messages(): array
    {
        return [
            'metode_pembayaran.required' => 'Kanal / metode pembayaran wajib dipilih.',
            'metode_pembayaran.in'       => 'Kanal pembayaran yang dipilih tidak valid.',
        ];
    }
}
