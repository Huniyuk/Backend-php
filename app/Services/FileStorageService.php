<?php

namespace App\Services;

use App\Services\Contracts\FileStorageServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileStorageService implements FileStorageServiceInterface
{
    public function store(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        return $file->store($directory, $disk);
    }

    /**
     * Simpan file gambar sebagai WebP dengan resolusi dan kualitas terkompresi.
     */
    public function storeImageAsWebp(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 512,
        int $quality = 80,
        string $disk = 'public'
    ): string {
        if (!extension_loaded('gd') || !function_exists('imagewebp')) {
            return $this->store($file, $directory, $disk);
        }

        $filePath = $file->getRealPath();
        if (!$filePath || !file_exists($filePath)) {
            return $this->store($file, $directory, $disk);
        }

        $rawContent = file_get_contents($filePath);
        if ($rawContent === false) {
            return $this->store($file, $directory, $disk);
        }

        $sourceImage = @imagecreatefromstring($rawContent);
        if (!$sourceImage) {
            return $this->store($file, $directory, $disk);
        }

        $origWidth = imagesx($sourceImage);
        $origHeight = imagesy($sourceImage);

        if ($origWidth <= 0 || $origHeight <= 0) {
            imagedestroy($sourceImage);
            return $this->store($file, $directory, $disk);
        }

        if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
            if ($origWidth >= $origHeight) {
                $targetWidth = $maxDimension;
                $targetHeight = (int) max(1, round(($origHeight / $origWidth) * $maxDimension));
            } else {
                $targetHeight = $maxDimension;
                $targetWidth = (int) max(1, round(($origWidth / $origHeight) * $maxDimension));
            }
        } else {
            $targetWidth = $origWidth;
            $targetHeight = $origHeight;
        }

        $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);

        // Pertahankan transparansi bila gambar sumber memiliki alpha channel (misal PNG/WebP transparan)
        imagealphablending($targetImage, false);
        imagesavealpha($targetImage, true);
        $transparent = imagecolorallocatealpha($targetImage, 0, 0, 0, 127);
        imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled(
            $targetImage,
            $sourceImage,
            0, 0, 0, 0,
            $targetWidth,
            $targetHeight,
            $origWidth,
            $origHeight
        );

        ob_start();
        imagewebp($targetImage, null, $quality);
        $webpContent = ob_get_clean();

        imagedestroy($sourceImage);
        imagedestroy($targetImage);

        if (empty($webpContent)) {
            return $this->store($file, $directory, $disk);
        }

        $filename = Str::random(40) . '.webp';
        $path = trim($directory, '/') . '/' . $filename;

        Storage::disk($disk)->put($path, $webpContent);

        return $path;
    }

    /**
     * Helper khusus menyimpan foto avatar pengguna dalam format WebP.
     */
    public function storeAvatar(UploadedFile $file, string $disk = 'public'): string
    {
        return $this->storeImageAsWebp($file, 'avatars', 512, 80, $disk);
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

            // Semua foto yang diunggah pengguna disimpan sebagai WebP agar ringan.
            $mime = (string) $file->getMimeType();
            if (str_starts_with($mime, 'image/') && extension_loaded('gd') && function_exists('imagewebp')) {
                $path = $this->storeImageAsWebp($file, $directory, 1920, 82, $disk);
                $stored[] = [
                    'file_path' => $path,
                    'file_name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) . '.webp',
                    'file_type' => 'image/webp',
                    'file_size' => (int) Storage::disk($disk)->size($path),
                ];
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
