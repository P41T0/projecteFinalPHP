<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function add(Product $product): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        // Hidden products and sections cannot be ordered, even with a handcrafted request.
        abort_unless($product->is_visible && $product->section?->is_visible, 404);

        // Reuse the authenticated user's open order, or create one if it does not exist.
        $order = $user->orders()->where('is_open', true)->first();
        if (! $order) {
            $order = new Order;

            $order->user_id = $user->id;
            // Use the first store alphabetically by population as the default pickup location.
            $order->store_id = Store::query()->orderBy('town')->firstOrFail()->id;
            $order->save();
        }
        $orderLine = $order->products()->where('product_id', $product->id)->first();

        // Adding an already-listed product leaves its existing quantity unchanged.
        $newQuantity = 1;

        if (! $orderLine) {
            // A new product starts in the order with quantity one.
            $order->products()->attach($product->id, ['quantity' => $newQuantity]);
        }

        return redirect()->route('cart.show');
    }

    public function confirm(Order $order): RedirectResponse
    {
        // Orders are private: a logged-in user can only confirm their own order.
        abort_unless($order->user_id === Auth::id(), 403);

        // A closed order is already confirmed and must not be changed again.
        if ($order->is_open != 1) {
            return redirect()->route('orders.show', $order->id);
        }

        if ($order->products->isEmpty()) {
            return redirect()->route('cart.show');
        }

        // Closing the order represents the confirmation of the purchase.
        $order->is_open = false;
        $order->save();

        return redirect()->route('orders.show', $order->id)->with('confirmed', true);
    }

    public function updateCart(CartRequest $request, Order $order): RedirectResponse
    {
        // Prevent users from modifying another user's order.
        abort_unless($order->user_id === Auth::id(), 403);

        if ($order->is_open == 1) {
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
        } else {
            return redirect()->route('orders.show', $order->id);
        }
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
        $totalPrice = 0;
        $productCount = 0;
        foreach ($order->products ?? [] as $product) {
            $totalPrice += $product->price * $product->pivot->quantity;
            $productCount++;
        }

        return view('orders.cart', ['productCount' => $productCount, 'order' => $order, 'totalPrice' => $totalPrice, 'stores' => Store::all()]);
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

        $totalPrice = 0;
        foreach ($order->products as $product) {
            $totalPrice += $product->price * $product->pivot->quantity;
        }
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
}
