<?php

namespace Tests\Unit;

use App\Services\FileStorageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileStorageServiceTest extends TestCase
{
    protected FileStorageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FileStorageService();
        Storage::fake('public');
    }

    public function test_it_converts_png_avatar_to_webp(): void
    {
        $file = UploadedFile::fake()->image('avatar.png', 300, 300);

        $storedPath = $this->service->storeAvatar($file);

        $this->assertStringStartsWith('avatars/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $content = Storage::disk('public')->get($storedPath);
        // Validasi header WebP: bytes 0-3 adalah "RIFF" dan bytes 8-11 adalah "WEBP"
        $this->assertStringStartsWith('RIFF', $content);
        $this->assertStringContainsString('WEBP', substr($content, 0, 16));
    }

    public function test_it_converts_jpg_avatar_to_webp(): void
    {
        $file = UploadedFile::fake()->image('profile.jpg', 600, 400);

        $storedPath = $this->service->storeAvatar($file);

        $this->assertStringStartsWith('avatars/', $storedPath);
        $this->assertStringEndsWith('.webp', $storedPath);
        Storage::disk('public')->assertExists($storedPath);

        $content = Storage::disk('public')->get($storedPath);
        $this->assertStringStartsWith('RIFF', $content);
        $this->assertStringContainsString('WEBP', substr($content, 0, 16));

        // Periksa resolusi gambar hasil konversi (harus di-scale down max dimension 512)
        $img = imagecreatefromstring($content);
        $this->assertNotFalse($img);
        $this->assertLessThanOrEqual(512, imagesx($img));
        $this->assertLessThanOrEqual(512, imagesy($img));
        imagedestroy($img);
    }
}
