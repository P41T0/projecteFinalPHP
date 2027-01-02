<?php

namespace App\Support;

use App\Models\Section;
use Illuminate\Support\Facades\Cache;

final class StorefrontCatalogCache
{
    private const string KEY = 'storefront.home_catalog.v3';

    private const int TTL_SECONDS = 60;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function get(): array
    {
        $cached = Cache::get(self::KEY);
        if (is_array($cached)) {
            /** @var array<int, array<string, mixed>> $cached */
            return $cached;
        }

        $lock = Cache::lock(self::KEY.'.lock', 5);

        $catalog = $lock->block(3, static function (): array {
            $cached = Cache::get(self::KEY);
            if (is_array($cached)) {
                /** @var array<int, array<string, mixed>> $cached */
                return $cached;
            }

            $catalog = Section::query()
                ->where('is_visible', true)
                ->with(['products' => fn ($query) => $query->where('is_visible', true)->with('images')])
                ->get()
                ->map(static function (Section $section): array {
                    $payload = $section->toArray();
                    $products = $payload['products'] ?? [];
                    if (is_array($products)) {
                        foreach ($products as $index => $product) {
                            if (is_array($product)) {
                                /** @var array<string, mixed> $product */
                                $product['image_url'] = ProductImageUrl::forProduct($product, 'small');
                                unset($product['images']);
                                $products[$index] = $product;
                            }
                        }
                    } else {
                        $products = [];
                    }
                    $payload['products'] = $products;

                    return $payload;
                })
                ->all();

            Cache::put(self::KEY, $catalog, now()->addSeconds(self::TTL_SECONDS));

            return $catalog;
        });

        if (! is_array($catalog)) {
            return [];
        }

        /** @var array<int, array<string, mixed>> $catalog */
        return $catalog;
    }

    public static function invalidate(): void
    {
        Cache::forget(self::KEY);
    }
}
