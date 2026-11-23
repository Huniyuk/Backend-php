<?php

namespace App\Http\Requests\LaporanKerusakan;

use App\Enums\PrioritasLaporanKerusakan;
use App\Enums\StatusLaporanKerusakan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'             => ['required', 'string', Rule::in(StatusLaporanKerusakan::values())],
            'prioritas'          => ['nullable', 'string', Rule::in(PrioritasLaporanKerusakan::values())],
            'nama_teknisi'       => ['nullable', 'string', 'max:100'],
            'catatan_penanganan' => ['nullable', 'string', 'max:1000'],
            'jadwal_perbaikan'   => ['nullable', 'date'],
            'tanggal_selesai'    => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status laporan wajib diisi.',
            'status.in'       => 'Status laporan yang dipilih tidak valid.',
            'prioritas.in'    => 'Prioritas penanganan tidak valid.',
        ];
    }
}
