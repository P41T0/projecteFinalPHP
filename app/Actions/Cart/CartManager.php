<?php

namespace App\Actions\Cart;

use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CartManager
{
    public function add(User $user, Product $product): void
    {
        DB::transaction(function () use ($user, $product): void {
            $user = $this->lockUser($user);
            $product = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $section = $product->section()->lockForUpdate()->firstOrFail();
            abort_unless($product->is_visible && $section->is_visible, 404);

            $order = $user->orders()->where('is_open', true)->first();
            if (! $order) {
                $order = new Order;
                $order->user_id = $user->id;
                $order->store_id = Store::query()->orderBy('town')->firstOrFail()->id;
                $order->save();
            }

            if (! $order->products()->where('product_id', $product->id)->exists()) {
                $order->products()->attach($product->id, ['quantity' => 1]);
            }
        }, 3);
    }

    /**
     * @param  array<array-key, int|string>  $quantities
     */
    public function update(User $user, Order $order, array $quantities, string $storeId): bool
    {
        return DB::transaction(function () use ($user, $order, $quantities, $storeId): bool {
            $this->lockUser($user);
            $order = $user->orders()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->is_open) {
                return false;
            }

            $productIds = array_keys($quantities);
            $attachedIds = $order->products()
                ->whereIn('products.id', $productIds)
                ->pluck('products.id')
                ->all();

            if (count($attachedIds) !== count($quantities)) {
                throw ValidationException::withMessages([
                    'products' => __('cart.invalid_products'),
                ]);
            }

            foreach ($quantities as $productId => $quantity) {
                $quantity = (int) $quantity;
                if ($quantity === 0) {
                    $order->products()->detach($productId);
                } else {
                    $order->products()->updateExistingPivot($productId, ['quantity' => $quantity]);
                }
            }

            $order->store_id = $storeId;
            $order->save();

            return true;
        }, 3);
    }

    /** @return 'closed'|'empty'|'confirmed' */
    public function confirm(User $user, Order $order): string
    {
        return DB::transaction(function () use ($user, $order): string {
            $this->lockUser($user);
            $order = $user->orders()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->is_open) {
                return 'closed';
            }

            $products = $order->products()->orderBy('products.id')->lockForUpdate()->get();
            if ($products->isEmpty()) {
                return 'empty';
            }

            $inventory = DB::table('store_inventory')
                ->where('store_id', $order->store_id)
                ->whereIn('product_id', $products->modelKeys())
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get(['product_id', 'quantity'])
                ->keyBy('product_id');

            foreach ($products as $product) {
                $quantity = (int) $product->pivot->quantity;
                $stock = $inventory->get($product->id);

                if ($stock === null || ! is_numeric($stock->quantity) || (int) $stock->quantity < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => __('cart.insufficient_stock'),
                    ]);
                }
            }

            foreach ($products as $product) {
                $quantity = (int) $product->pivot->quantity;
                $updated = DB::table('store_inventory')
                    ->where('store_id', $order->store_id)
                    ->where('product_id', $product->id)
                    ->where('quantity', '>=', $quantity)
                    ->decrement('quantity', $quantity);

                if ($updated !== 1) {
                    throw ValidationException::withMessages([
                        'stock' => __('cart.insufficient_stock'),
                    ]);
                }

                $order->products()->updateExistingPivot($product->id, ['unit_price' => $product->price]);
            }

            $order->is_open = false;
            $order->save();

            return 'confirmed';
        }, 3);
    }

    public function collect(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::query()->whereKey($order->id)
                ->where('is_open', false)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->collected_at !== null) {
                return false;
            }

            $order->collected_at = now();
            $order->save();
            Log::info('Order collection recorded.', ['order_id' => $order->id]);

            return true;
        }, 3);
    }

    private function lockUser(User $user): User
    {
        return User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }
}
