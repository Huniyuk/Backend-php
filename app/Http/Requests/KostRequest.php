<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class KostRequest extends FormRequest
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
            'kost_id' => 'nullable|string',
            'id' => 'nullable|string',
            'nama_kost' => 'required|max:100|string',
            'jumlah_kamar' => 'required|integer',
            'status_kamar' => 'required|string',
            'alamat' => 'nullable|string',
            'harga' => 'nullable|integer|min:0',
            'deskripsi' => 'nullable|string',
            'status_verifikasi' => 'nullable|string',
            'catatan_admin' => 'nullable|string',
            'foto_kost' => 'nullable|string',
            'kategori_id' => 'nullable|string',
            'nama_kategori' => 'nullable|string',
            'sisa_kamar' => 'nullable|integer',
            'nama_fasilitas' => 'required|string'
        ];
    }

    public function messages() {

        return [

            'nama_kost.required' => "nama kost harus diisi",
            'nama_kost.min' => 'nama kost harus kurang dari 15',
            'nama_kost.string' => 'nama kost harus berupa huruf',
            
            'jumlah_kamar.required' => 'jumlah_kamar harus diisi',
            'jumlah_kamar.integer' => 'jumlah kamar harus berupa angka',

            'status_kamar.required' => 'status kamar harus diisi',
            'status_kamar.string' => 'status kamar harus berupa huruf',
            'alamat.required' => 'alamat harus diisi',
            'alamat.string' => 'alamat harus berupa huruf',

            'harga.required' => 'harga harus diisi',
            'harga.integer' => 'harga harus berupa angka',

            'deskripsi.required' => 'deskripsi harus diisi',
            'deskripsi.string' => 'deskripsi tidak boleh angka semua',

            'nama_fasilitas.required' => 'nama fasilitas harus diisi',
            'nama_fasilitas.string' => 'nama fasilitas harus berupa huruf'
            

        ];

    }
}
