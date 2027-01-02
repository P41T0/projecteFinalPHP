<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateProductImageVariant implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $path) {}

    public function handle(): void
    {
        $disk = Storage::disk('public');
        $contents = $disk->get($this->path);
        if (! is_string($contents)) {
            return;
        }

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            return;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 1024 / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $variant = imagecreatetruecolor($targetWidth, $targetHeight);
        if (function_exists('imagealphablending')) {
            imagealphablending($variant, false);
            imagesavealpha($variant, true);
        }
        imagecopyresampled($variant, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($image);
        $image = $variant;

        $webpPath = pathinfo($this->path, PATHINFO_FILENAME).'.webp';
        ob_start();
        $saved = @imagewebp($image, null, 82);
        $webp = ob_get_clean();
        if ($saved && is_string($webp) && $webp !== '') {
            $disk->put($webpPath, $webp);
        }

        if (function_exists('imageavif')) {
            ob_start();
            $saved = imageavif($image, null, 82);
            $avif = ob_get_clean();
            if ($saved && is_string($avif) && $avif !== '') {
                $disk->put(pathinfo($this->path, PATHINFO_FILENAME).'.avif', $avif);
            }
        }

        imagedestroy($image);
    }
}
