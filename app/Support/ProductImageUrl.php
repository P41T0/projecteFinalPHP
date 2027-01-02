<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;

final class ProductImageUrl
{
    /**
     * @param  Product|array<string, mixed>  $product
     */
    public static function forProduct(Product|array $product): string
    {
        $image = is_array($product) ? ($product['image'] ?? null) : $product->image;
        if (! is_string($image) || $image === '') {
            return asset('images/product-placeholder.svg');
        }

        if (! Storage::disk('public')->exists($image)) {
            return asset('images/product-placeholder.svg');
        }

        $base = pathinfo($image, PATHINFO_FILENAME);
        $formats = ['avif', 'webp'];
        foreach ($formats as $format) {
            $variant = "{$base}.{$format}";
            if (Storage::disk('public')->exists($variant)) {
                return Storage::disk('public')->url($variant);
            }
        }

        return Storage::disk('public')->url($image);
    }
}
