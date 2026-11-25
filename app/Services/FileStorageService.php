<?php

namespace App\Services;

use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileStorageService implements FileStorageServiceInterface
{
    public function store(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        return $file->store($directory, $disk);
    }

    /**
     * Simpan beberapa file upload sekaligus dan kembalikan metadata file.
     *
     * @param array<UploadedFile> $files
     * @return array<array<string, mixed>>
     */
    public function storeManyWithMetadata(array $files, string $directory, string $disk = 'public'): array
    {
        $stored = [];

        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }

            $path = $this->store($file, $directory, $disk);
            $stored[] = [
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ];
        }

        return $stored;
    }

    public function delete(?string $path, string $disk = 'public'): bool
    {
        if (empty($path)) {
            return false;
        }

        if (Storage::disk($disk)->exists($path)) {
            return (bool) Storage::disk($disk)->delete($path);
        }

        return false;
    }
}
