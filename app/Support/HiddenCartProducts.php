<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class HiddenCartProducts
{
    public static function removeProduct(Product $product): void
    {
        self::removeFromOpenOrders(Product::query()->whereKey($product->getKey()));
    }

    public static function removeSection(Section $section): void
    {
        Product::query()->where('section_id', $section->getKey())
            ->orderBy('id')->lockForUpdate()->get(['id']);

        self::removeFromOpenOrders(Product::query()->where('section_id', $section->getKey()));
    }

    /** @param Builder<Product> $products */
    private static function removeFromOpenOrders(Builder $products): void
    {
        Order::query()->where('is_open', true)
            ->whereHas('products', fn (Builder $query) => $query->whereIn(
                'products.id',
                (clone $products)->select('id')
            ))
            ->lockForUpdate()
            ->chunkById(100, function (Collection $orders) use ($products): void {
                DB::table('order_lines')
                    ->whereIn('order_id', $orders->modelKeys())
                    ->whereIn('product_id', (clone $products)->select('id')->toBase())
                    ->delete();
            }, column: 'orders.id', alias: 'id');
    }
}
