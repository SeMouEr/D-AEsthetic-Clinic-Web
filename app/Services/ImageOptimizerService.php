<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageOptimizerService
{
    /** Maximum stored file size in bytes (3 MB). */
    public const MAX_BYTES = 3 * 1024 * 1024;

    /** Maximum accepted source file size in bytes (20 MB). */
    public const MAX_INPUT_BYTES = 20 * 1024 * 1024;

    /** Maximum width in pixels before downscaling. */
    private const MAX_WIDTH = 1920;

    /**
     * Store an uploaded image, auto-compressing files above MAX_BYTES.
     * Converts oversized images to WebP and reduces quality and dimensions
     * until the stored file is below MAX_BYTES.
     * Returns the path relative to the public storage disk.
     *
     * @param  string  $directory  Sub-directory inside public disk
     */
    public function storeOptimized(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): string
    {
        if (($file->getSize() ?: 0) <= self::MAX_BYTES) {
            return $file->store($directory, $disk);
        }

        $manager = new ImageManager(new Driver);
        $image = $manager->read($file->getRealPath());
        $filename = Str::uuid().'.webp';
        $diskPath = $directory.'/'.$filename;

        // Downscale width if larger than MAX_WIDTH (aspect ratio preserved)
        if ($image->width() > self::MAX_WIDTH) {
            $image->scaleDown(width: self::MAX_WIDTH);
        }

        $quality = 85;
        $encoded = null;

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $encoded = $image->toWebp($quality);

            if (strlen((string) $encoded) < self::MAX_BYTES) {
                break;
            }

            if ($quality > 25) {
                $quality -= 5;

                continue;
            }

            $nextWidth = max(320, (int) floor($image->width() * 0.85));
            if ($nextWidth >= $image->width()) {
                break;
            }

            $image->scaleDown(width: $nextWidth);
            $quality = 80;
        }

        if ($encoded === null || strlen((string) $encoded) >= self::MAX_BYTES) {
            throw new \RuntimeException('Gambar tidak dapat dikompres hingga di bawah 3 MB.');
        }

        Storage::disk($disk)->put($diskPath, (string) $encoded);

        return $diskPath;
    }
}
