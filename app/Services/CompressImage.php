<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Compres + resize + auto-rotate (EXIF orientation) lalu simpan ke disk public.
 *
 * Keamanan:
 *   - File diverifikasi sebagai gambar raster asli (bukan sekadar extension/MIME klaim).
 *   - Dimensi dibatasi sebelum diproses (anti image-bomb / decompression bomb).
 *   - Output selalu di-re-encode ke JPEG, sehingga payload berbahaya di dalam
 *     file asli (polyglot, script, dll) tidak ikut tersimpan.
 */
class CompressImage
{
    /** Dimensi maksimum sumber sebelum diproses (anti bomb) */
    private const MAX_SOURCE_WIDTH  = 6000;
    private const MAX_SOURCE_HEIGHT = 6000;
    private const MAX_SOURCE_PIXELS  = 24000000; // 24 MP

    /** Dimensi output maksimum */
    private const MAX_WIDTH  = 1920;
    private const MAX_HEIGHT = 1920;

    /** JPEG quality */
    private const QUALITY = 80;

    /**
     * MIME yang boleh diproses (hasil pemeriksaan header file, bukan klaim browser)
     */
    private const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /**
     * Compres + resize + auto-rotate (EXIF orientation) lalu simpan ke disk public.
     *
     * @throws \RuntimeException jika file bukan gambar valid / terlalu besar / bermuatan jahat
     */
    public function compressAndStore($file, $directory)
    {
        $realPath = $file->getRealPath();

        if (! $realPath || ! is_readable($realPath)) {
            throw new \RuntimeException('Uploaded file is not readable');
        }

        // 1. Verifikasi tipe file berdasarkan isi (bukan extension / MIME dari client)
        $this->assertRealImage($realPath);

        // 2. Verifikasi ukuran file
        $size = filesize($realPath);

        if ($size === false || $size <= 0) {
            throw new \RuntimeException('Uploaded file is empty');
        }

        // 3. Load gambar (setiap decoding dibatasi GD)
        $imageData = @file_get_contents($realPath);

        if ($imageData === false || $imageData === '') {
            throw new \RuntimeException('Failed to read uploaded file');
        }

        $image = @imagecreatefromstring($imageData);

        if ($image === false) {
            throw new \RuntimeException('Failed to create image from uploaded file');
        }

        unset($imageData);

        // 4. Anti image-bomb: cek dimensi & jumlah piksel
        $this->assertSafeDimensions($image);

        // 5. Terapkan orientasi EXIF (foto dari kamera HP sering menyimpan rotasi di metadata)
        $image = $this->applyExifOrientation($image, $realPath);

        $originalWidth  = imagesx($image);
        $originalHeight = imagesy($image);

        $ratio = min(self::MAX_WIDTH / $originalWidth, self::MAX_HEIGHT / $originalHeight);

        if ($ratio < 1) {
            $newWidth  = max(1, (int) ($originalWidth * $ratio));
            $newHeight = max(1, (int) ($originalHeight * $ratio));
        } else {
            $newWidth  = $originalWidth;
            $newHeight = $originalHeight;
        }

        $compressedImage = imagecreatetruecolor($newWidth, $newHeight);

        // Preserve transparency for PNG
        imagealphablending($compressedImage, false);
        imagesavealpha($compressedImage, true);

        imagecopyresampled(
            $compressedImage,
            $image,
            0, 0, 0, 0,
            $newWidth,
            $newHeight,
            $originalWidth,
            $originalHeight
        );

        // 6. Output selalu JPEG -> payload dari file asli tidak ikut tersimpan
        $filename = Str::uuid() . '.jpg';
        $path     = $directory . '/' . $filename;
        $tempPath = sys_get_temp_dir() . '/' . $filename;

        if (! imagejpeg($compressedImage, $tempPath, self::QUALITY)) {
            imagedestroy($image);
            imagedestroy($compressedImage);

            throw new \RuntimeException('Failed to encode output image');
        }

        $stored = Storage::disk('public')->put($path, file_get_contents($tempPath));

        imagedestroy($image);
        imagedestroy($compressedImage);
        @unlink($tempPath);

        if (! $stored) {
            throw new \RuntimeException('Failed to store compressed image');
        }

        return $path;
    }

    /**
     * Pastikan file benar-benar gambar raster yang didukung.
     *
     * Mengbordir extension dan content-type dari client; yang dipakai hanya
     * hasil deteksi GD/getimagesize terhadap isi file.
     */
    private function assertRealImage(string $path): void
    {
        $info = @getimagesize($path);

        if ($info === false || empty($info['mime'])) {
            throw new \RuntimeException('Uploaded file is not a valid image');
        }

        if (! in_array($info['mime'], self::ALLOWED_MIME, true)) {
            throw new \RuntimeException('Unsupported image type: ' . $info['mime']);
        }
    }

    /**
     * Anti image-bomb: tolak gambar dengan dimensi atau jumlah piksel berlebihan.
     */
    private function assertSafeDimensions($image): void
    {
        $width  = imagesx($image);
        $height = imagesy($image);

        if ($width <= 0 || $height <= 0) {
            throw new \RuntimeException('Invalid image dimensions');
        }

        if ($width > self::MAX_SOURCE_WIDTH || $height > self::MAX_SOURCE_HEIGHT) {
            throw new \RuntimeException('Image dimensions too large');
        }

        if (($width * $height) > self::MAX_SOURCE_PIXELS) {
            throw new \RuntimeException('Image pixel count too large');
        }
    }

    /**
     * Rotasi gambar mengikuti EXIF Orientation tag.
     */
    private function applyExifOrientation($image, $path)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        try {
            $exif = @exif_read_data($path);
        } catch (\Throwable $e) {
            return $image;
        }

        if (! is_array($exif) || ! isset($exif['Orientation'])) {
            return $image;
        }

        $orientation = (int) $exif['Orientation'];

        $rotated = match ($orientation) {
            3       => imagerotate($image, 180, 0),
            6       => imagerotate($image, -90, 0),
            8       => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated !== false && $rotated !== null) {
            imagedestroy($image);

            // Pertahankan transparansi (PNG) setelah rotasi
            imagealphablending($rotated, false);
            imagesavealpha($rotated, true);

            return $rotated;
        }

        return $image;
    }
}
