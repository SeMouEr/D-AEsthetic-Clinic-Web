<?php

namespace Tests\Unit;

use App\Services\ImageOptimizerService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizerServiceTest extends TestCase
{
    public function test_large_image_is_stored_below_three_mb(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('PHP GD extension is required for server-side compression.');
        }

        Storage::fake('public');

        $sourcePath = tempnam(sys_get_temp_dir(), 'image-').'.jpg';
        $image = imagecreatetruecolor(2400, 1800);
        mt_srand(1234);

        for ($x = 0; $x < 2400; $x++) {
            for ($y = 0; $y < 1800; $y++) {
                imagesetpixel($image, $x, $y, imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
            }
        }

        imagejpeg($image, $sourcePath, 100);
        imagedestroy($image);

        $uploadedFile = new UploadedFile($sourcePath, 'large-photo.jpg', 'image/jpeg', null, true);
        $path = (new ImageOptimizerService)->storeOptimized($uploadedFile, 'optimized');

        $storedContents = Storage::disk('public')->get($path);

        $this->assertStringEndsWith('.webp', $path);
        $this->assertLessThan(ImageOptimizerService::MAX_BYTES, strlen($storedContents));

        @unlink($sourcePath);
    }
}
