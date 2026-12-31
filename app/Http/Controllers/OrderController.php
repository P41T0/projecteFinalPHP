<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Section;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function add(Product $product): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return DB::transaction(function () use ($user, $product): RedirectResponse {
            $user = $this->lockUser($user);

            $product = Product::query()->whereKey($product->getKey())->lockForUpdate()->firstOrFail();
            $section = Section::query()->whereKey($product->section_id)->lockForUpdate()->firstOrFail();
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

            return redirect()->route('cart.show');
        }, 3);
    }

    public function confirm(Order $order): RedirectResponse
    {
        // Orders are private: a logged-in user can only confirm their own order.
        abort_unless($order->user_id === Auth::id(), 403);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return DB::transaction(function () use ($user, $order): RedirectResponse {
            $user = $this->lockUser($user);
            $order = $user->orders()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->is_open != 1) {
                return redirect()->route('orders.show', $order->id);
            }

            // Lock catalog prices in a consistent order while the snapshot is recorded.
            $products = $order->products()->orderBy('products.id')->lockForUpdate()->get();
            if ($products->isEmpty()) {
                return redirect()->route('cart.show');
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

            return redirect()->route('orders.show', $order->id)->with('confirmed', true);
        }, 3);
    }

    public function updateCart(CartRequest $request, Order $order): RedirectResponse
    {
        // Prevent users from modifying another user's order.
        abort_unless($order->user_id === Auth::id(), 403);

        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return DB::transaction(function () use ($request, $order, $user): RedirectResponse {
            $user = $this->lockUser($user);
            $order = $user->orders()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->is_open != 1) {
                return redirect()->route('orders.show', $order->id);
            }

            /** @var array{products: array<array-key, int|string>, store_id: string} $validated */
            $validated = $request->validated();
            $products = $validated['products'];

            $productIds = array_keys($products);
            $attachedIds = $order->products()
                ->whereIn('products.id', $productIds)
                ->pluck('products.id')
                ->all();

            // Reject submitted products that are not actually lines of this order.
            if (count($attachedIds) !== count($products)) {
                throw ValidationException::withMessages([
                    'products' => __('cart.invalid_products'),
                ]);
            }

            foreach ($products as $productId => $quantity) {
                $quantity = (int) $quantity;
                if ($quantity === 0) {
                    // Quantity zero removes the product from the pivot table.
                    $order->products()->detach($productId);
                } else {
                    // Update only the quantity stored in order_lines.
                    $order->products()->updateExistingPivot($productId, ['quantity' => $quantity]);
                }
            }
            $order->store_id = $validated['store_id'];
            $order->save();

            if ($order->products->isEmpty()) {
                return redirect()->route('home');
            }

            return redirect()->route('cart.show');
        }, 3);
    }

    /**
     * Show the open order without creating or changing it.
     */
    public function index(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $order = $user->orders()->where('is_open', true)->first();
        // Count distinct product lines; quantities contribute only to the price total.
        $totalPrice = '0.00';
        $productCount = 0;
        foreach ($order->products ?? [] as $product) {
            $totalPrice = bcadd($totalPrice, bcmul($product->price, (string) $product->pivot->quantity, 2), 2);
            $productCount++;
        }

        return view('orders.cart', ['productCount' => $productCount, 'order' => $order, 'totalPrice' => $totalPrice, 'stores' => Store::all()]);
    }

    public function history(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $orders = $user->orders()->where('is_open', false)
            ->with(['store', 'products'])
            ->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15);

        return view('orders.history', ['orders' => $orders]);
    }

    public function pending(): View
    {
        $orders = Order::query()->where('is_open', false)->whereNull('collected_at')
            ->with(['user', 'store', 'products'])
            ->orderBy('created_at')->orderBy('id')
            ->paginate(15);

        return view('orders.pending', ['orders' => $orders]);
    }

    public function collect(Order $order): RedirectResponse
    {
        $collected = DB::transaction(function () use ($order): bool {
            $order = Order::query()->whereKey($order->id)
                ->where('is_open', false)->lockForUpdate()->firstOrFail();

            if ($order->collected_at !== null) {
                return false;
            }

            $order->collected_at = now();
            $order->save();

            return true;
        }, 3);

        return redirect()->route('admin.orders.pending')
            ->with('status', $collected ? __('cart.collection_saved') : __('cart.already_collected'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void {}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void {}

    /**
     * Show a confirmed order. Open orders are sent back to the cart.
     */
    public function show(Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->is_open == 1) {
            return redirect()->route('cart.show');
        }

        $totalPrice = $order->confirmedTotal();
        // State 2 announces a fresh confirmation; state 0 is a later visit.
        $messageState = session('confirmed') ? 2 : 0;
        $store = Store::findOrFail($order->store_id)->town;

        return view('orders.confirmation', ['order' => $order, 'messageState' => $messageState, 'totalPrice' => $totalPrice, 'store' => $store]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Order $order): void {}

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order): void {}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order): void {}

    private function lockUser(User $user): User
    {
        // All cart mutations and account deletion serialize on the same user row.
        return User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
    }
}
