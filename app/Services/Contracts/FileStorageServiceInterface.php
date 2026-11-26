<?php

namespace App\Services\Contracts;

use Illuminate\Http\UploadedFile;

interface FileStorageServiceInterface
{
    public function store(UploadedFile $file, string $directory, string $disk = 'public'): string;

    /**
     * Simpan file gambar sebagai WebP dengan resolusi dan kualitas terkompresi.
     */
    public function storeImageAsWebp(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 512,
        int $quality = 80,
        string $disk = 'public'
    ): string;

    /**
     * Helper khusus menyimpan foto avatar pengguna dalam format WebP.
     */
    public function storeAvatar(UploadedFile $file, string $disk = 'public'): string;

    /**
     * @param array<UploadedFile> $files
     * @return array<array<string, mixed>>
     */
    public function storeManyWithMetadata(array $files, string $directory, string $disk = 'public'): array;

    public function delete(?string $path, string $disk = 'public'): bool;
}
