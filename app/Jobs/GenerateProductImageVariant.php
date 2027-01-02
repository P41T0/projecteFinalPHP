<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Support\StorefrontCatalogCache;
use GdImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class GenerateProductImageVariant implements ShouldQueue
{
    use Queueable;

    /** Longest edge in pixels for catalog cards and the product gallery. */
    public const array SIZES = ['small' => 480, 'large' => 1024];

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

        $variants = [];
        foreach (self::SIZES as $size => $maximum) {
            $webp = $this->resize($image, $maximum);
            if ($webp !== null) {
                $variant = ProductImage::variantPath($this->path, $size);
                $disk->put($variant, $webp);
                $variants["{$size}_path"] = $variant;
            }
        }
        imagedestroy($image);

        if ($variants === []) {
            return;
        }

        // The image may have been removed while this job was queued.
        if (ProductImage::query()->where('path', $this->path)->update($variants) === 0) {
            $disk->delete(array_values($variants));

            return;
        }

        StorefrontCatalogCache::invalidate();
    }

    private function resize(GdImage $image, int $maximum): ?string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maximum / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $variant = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($variant, false);
        imagesavealpha($variant, true);
        imagecopyresampled($variant, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $saved = @imagewebp($variant, null, 82);
        $webp = ob_get_clean();
        imagedestroy($variant);

        return $saved && is_string($webp) && $webp !== '' ? $webp : null;
    }
}
