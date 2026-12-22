<?php

namespace App\Http\Requests\Auth;

use App\Enums\RoleName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/**
 * @OA\Schema(
 *     schema="UpdateProfileRequest",
 *     @OA\Property(property="name", type="string", maxLength=255),
 *     @OA\Property(property="email", type="string", format="email", maxLength=255),
 *     @OA\Property(property="phone_number", type="string", maxLength=25, nullable=true),
 *     @OA\Property(property="alamat_domisili", type="string", maxLength=500, nullable=true),
 *     @OA\Property(property="remove_avatar", type="boolean", nullable=true),
 *     @OA\Property(property="hapus_avatar", type="boolean", nullable=true),
 *     @OA\Property(property="avatar", type="string", nullable=true, description="File gambar (multipart) atau data URI base64."),
 *     @OA\Property(property="nama_kos", type="string", maxLength=255, nullable=true, description="Hanya untuk owner.")
 * )
 */
class UpdateProfileRequest extends FormRequest
{
    protected const AVATAR_ALIASES = [
        'avatar',
        'foto_profile',
        'foto_profil',
        'photo',
        'foto',
        'image',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (self::AVATAR_ALIASES as $field) {
            if ($field === 'avatar') {
                continue;
            }

            if ($this->hasFile($field) && !$this->hasFile('avatar')) {
                $file = $this->file($field);
                $this->files->set('avatar', is_array($file) ? ($file[0] ?? null) : $file);
                break;
            }

            $raw = $this->input($field);
            if (is_string($raw) && str_starts_with($raw, 'data:image/') && !$this->filled('avatar')) {
                $this->merge(['avatar' => $raw]);
                break;
            }
        }

        if ($this->hasFile('avatar')) {
            $file = $this->file('avatar');
            if (is_array($file)) {
                $this->files->set('avatar', $file[0] ?? null);
            }
        }
    }

    public function rules(): array
    {
        $avatarValue = $this->input('avatar');
        $isBase64Image = is_string($avatarValue) && str_starts_with($avatarValue, 'data:image/');

        $rules = [
            'name'          => ['sometimes', 'required', 'string', 'max:255'],
            'email'         => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()?->id)],
            'phone_number'    => ['nullable', 'string', 'max:25'],
            'alamat_domisili' => ['nullable', 'string', 'max:500'],
            'remove_avatar'   => ['nullable', 'boolean'],
            'hapus_avatar'  => ['nullable', 'boolean'],
            'avatar'        => $isBase64Image
                ? ['nullable', 'string', 'regex:/^data:image\/(jpeg|jpg|png|webp);base64,/i']
                : ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];

        if ($this->user()?->hasRole(RoleName::OWNER_KOS)) {
            $rules['nama_kos'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama wajib diisi.',
            'name.max'       => 'Nama maksimal 255 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
            'email.unique'   => 'Alamat email sudah digunakan oleh akun lain.',
            'avatar.image'   => 'Foto profil harus berupa file gambar.',
            'avatar.mimes'   => 'Format gambar yang diperbolehkan: jpeg, png, jpg, webp.',
            'avatar.max'     => 'Ukuran foto profil maksimal 2MB.',
            'avatar.regex'   => 'Format gambar base64 harus berupa jpeg, png, jpg, atau webp.',
            'nama_kos.max'        => 'Nama kos maksimal 255 karakter.',
            'alamat_domisili.max' => 'Alamat domisili maksimal 500 karakter.',
        ];
    }

    public function resolveAvatarFile(): ?UploadedFile
    {
        foreach (self::AVATAR_ALIASES as $field) {
            if (!$this->hasFile($field)) {
                continue;
            }

            $file = $this->file($field);
            if (is_array($file)) {
                $file = $file[0] ?? null;
            }

            if ($file instanceof UploadedFile) {
                return $file;
            }
        }

        return null;
    }
}
