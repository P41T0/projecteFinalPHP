<?php

namespace App\Actions\Products;

use App\Jobs\GenerateProductImageVariant;
use App\Jobs\ScanUploadedImage;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Support\HiddenCartProducts;
use App\Support\StorefrontCatalogCache;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class SaveProduct
{
    /**
     * Create or update a product together with its gallery.
     *
     * @param  array{name_ca: string, name_es: string, name_en: string, description_ca: string, description_es: string, description_en: string, section_id: string, price: numeric-string, is_visible: bool}  $attributes
     * @param  list<UploadedFile>  $images
     * @param  list<string>  $removeIds
     * @param  array<string, int>  $positions  requested 1-based position by image id
     */
    public static function handle(?string $productId, array $attributes, array $images = [], array $removeIds = [], array $positions = []): void
    {
        $paths = [];
        $obsoleteFiles = [];
        $saved = false;
        try {
            foreach ($images as $image) {
                $paths[] = self::storeImage($image);
            }

            $obsoleteFiles = DB::transaction(function () use ($productId, $attributes, $paths, $removeIds, $positions): array {
                $product = $productId === null
                    ? new Product
                    : Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
                $product->fill($attributes);
                $section = Section::query()->whereKey($product->section_id)->lockForUpdate()->firstOrFail();
                $product->save();
                $obsoleteFiles = ProductImageManager::sync($product, $paths, $removeIds, $positions);

                if ($productId === null) {
                    foreach (Store::all() as $store) {
                        $product->stores()->attach($store->id, ['quantity' => 0]);
                    }
                } elseif (! $product->is_visible || ! $section->is_visible) {
                    HiddenCartProducts::removeProduct($product);
                }

                return $obsoleteFiles;
            }, 3);
            $saved = true;
        } finally {
            if (! $saved && $paths !== [] && ! Storage::disk('public')->delete($paths)) {
                Log::error('Unable to remove product images after a failed save.', ['paths' => $paths]);
            }
        }

        if ($obsoleteFiles !== [] && ! Storage::disk('public')->delete($obsoleteFiles)) {
            Log::warning('Unable to remove deleted product images.', ['paths' => $obsoleteFiles]);
        }

        $scan = is_string(config('integrations.clamav.host')) && config('integrations.clamav.host') !== '';
        foreach ($paths as $path) {
            if ($scan) {
                dispatch(new ScanUploadedImage($path));
            }
            dispatch(new GenerateProductImageVariant($path));
        }

        StorefrontCatalogCache::invalidate();
    }

    private static function storeImage(UploadedFile $image): string
    {
        // The extension comes from the decoded header, never from the name or type sent by the browser.
        $info = getimagesize($image->getRealPath());
        $extension = match ($info === false ? null : $info[2]) {
            IMAGETYPE_JPEG => 'jpg',
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_GIF => 'gif',
            IMAGETYPE_WEBP => 'webp',
            default => throw new RuntimeException('Unsupported product image.'),
        };

        // Store the original upload unchanged; validation does not re-encode or sanitize it.
        $path = $image->storeAs('', Str::random(40).'.'.$extension, 'public');

        if ($path === false) {
            throw new RuntimeException('Unable to store the product image.');
        }

        return $path;
    }
}
