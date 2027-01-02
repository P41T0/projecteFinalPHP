<?php

namespace App\Actions\Products;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Validation\ValidationException;

final class ProductImageManager
{
    public const int MAX_PER_PRODUCT = 5;

    /**
     * Apply removals, ordering and new uploads to a product's gallery.
     * The caller must hold a lock on the product row inside a transaction.
     *
     * @param  list<string>  $newPaths
     * @param  list<string>  $removeIds
     * @param  array<string, int>  $positions  requested 1-based position by image id
     * @return list<string> files that can be deleted once the transaction commits
     */
    public static function sync(Product $product, array $newPaths, array $removeIds = [], array $positions = []): array
    {
        $images = ProductImage::query()
            ->where('product_id', $product->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get();
        $removed = $images->whereIn('id', $removeIds);
        $kept = $images->whereNotIn('id', $removeIds)->values();

        if ($kept->count() + count($newPaths) > self::MAX_PER_PRODUCT) {
            throw ValidationException::withMessages([
                'images' => [__('validation.max_product_images', ['max' => self::MAX_PER_PRODUCT])],
            ]);
        }

        // On equal positions the image that was moved goes first, so entering "1" makes it the main one.
        $ordered = $kept
            ->map(function (ProductImage $image, int $index) use ($positions): array {
                $position = $positions[$image->id] ?? $index + 1;

                return ['image' => $image, 'order' => [$position, $position === $index + 1 ? 1 : 0, $index]];
            })
            ->sortBy('order')
            ->values();

        foreach ($removed as $image) {
            $image->delete();
        }

        foreach ($ordered as $position => $item) {
            $item['image']->update(['position' => $position]);
        }

        foreach ($newPaths as $offset => $path) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $path,
                'position' => $ordered->count() + $offset,
            ]);
        }

        $files = [];
        foreach ($removed as $image) {
            array_push($files, ...$image->files());
        }

        return $files;
    }
}
