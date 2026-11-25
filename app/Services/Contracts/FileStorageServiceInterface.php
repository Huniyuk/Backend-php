<?php

namespace App\Services\Contracts;

use Illuminate\Http\UploadedFile;

interface FileStorageServiceInterface
{
    public function store(UploadedFile $file, string $directory, string $disk = 'public'): string;

    /**
     * @param array<UploadedFile> $files
     * @return array<array<string, mixed>>
     */
    public function storeManyWithMetadata(array $files, string $directory, string $disk = 'public'): array;

    public function delete(?string $path, string $disk = 'public'): bool;
}
