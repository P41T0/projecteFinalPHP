<?php

namespace App\Support;

use App\Jobs\GenerateProductImageVariant;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Storage;

final class ProductImageUrl
{
    /**
     * URL of the product's main image.
     *
     * @param  Product|array<string, mixed>  $product  a model or its serialized form with loaded images
     */
    public static function forProduct(Product|array $product, string $size = 'large'): string
    {
        if ($product instanceof Product) {
            return self::forImage($product->images->first(), $size);
        }

        $images = $product['images'] ?? null;
        $image = is_array($images) ? ($images[0] ?? null) : null;

        /** @var array<string, mixed>|null $image */
        return self::forImage(is_array($image) ? $image : null, $size);
    }

    /**
     * Responsive candidates, or null while the resized variants are still queued.
     */
    public static function srcset(?ProductImage $image): ?string
    {
        if ($image === null) {
            return null;
        }

        $candidates = [];
        foreach (GenerateProductImageVariant::SIZES as $size => $width) {
            $path = $image->getAttribute("{$size}_path");
            if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
                return null;
            }

            $candidates[] = Storage::disk('public')->url($path)." {$width}w";
        }

        return implode(', ', $candidates);
    }

    /**
     * @param  ProductImage|array<string, mixed>|null  $image
     */
    public static function forImage(ProductImage|array|null $image, string $size = 'large'): string
    {
        if ($image instanceof ProductImage) {
            $image = $image->getAttributes();
        }

        // Prefer the requested variant and fall back to the original while it is still queued.
        foreach (["{$size}_path", 'path'] as $attribute) {
            $path = $image[$attribute] ?? null;
            if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        }

        return asset('images/product-placeholder.svg');
    }
}
