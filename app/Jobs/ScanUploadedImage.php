<?php

namespace App\Jobs;

use App\Models\ProductImage;
use App\Support\ClamAvScanner;
use App\Support\StorefrontCatalogCache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ScanUploadedImage implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $path) {}

    public function handle(ClamAvScanner $scanner): void
    {
        $contents = Storage::disk('public')->get($this->path);
        if (! is_string($contents)) {
            return;
        }

        if ($scanner->scan($contents)) {
            return;
        }

        $files = [$this->path];
        foreach (array_keys(GenerateProductImageVariant::SIZES) as $size) {
            $files[] = ProductImage::variantPath($this->path, $size);
        }
        Storage::disk('public')->delete($files);
        ProductImage::query()->where('path', $this->path)->delete();
        StorefrontCatalogCache::invalidate();
        Log::warning('A malware scan rejected a product image.', ['path' => $this->path]);
    }
}
