<?php

namespace App\Jobs;

use App\Models\Product;
use App\Support\ClamAvScanner;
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

        Storage::disk('public')->delete($this->path);
        Product::query()->where('image', $this->path)->update(['image' => null]);
        Log::warning('A malware scan rejected a product image.', ['path' => $this->path]);
    }
}
