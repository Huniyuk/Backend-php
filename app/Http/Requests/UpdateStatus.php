<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatus extends FormRequest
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
            'status'           => ['required', 'string', Rule::in(['pending', 'disetujui', 'ditolak'])],
            'alasan_penolakan' => ['required_if:status,ditolak', 'nullable', 'string', 'max:500'],
            'kamar_id'         => ['nullable', 'uuid', 'exists:kamar,kamar_id'],
        ];
    }
}
