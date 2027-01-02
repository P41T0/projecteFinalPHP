<?php

namespace App\Http\Controllers;

use App\Actions\Cart\CartManager;
use App\Http\Requests\CartRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private readonly CartManager $cartManager) {}

    public function add(Product $product): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $this->cartManager->add($user, $product);

        return redirect()->route('cart.show');
    }

    public function confirm(Order $order): RedirectResponse
    {
        // Orders are private: a logged-in user can only confirm their own order.
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        Gate::forUser($user)->authorize('confirm', $order);

        if (! $order->is_open) {
            return redirect()->route('orders.show', $order->id);
        }

        $result = $this->cartManager->confirm($user, $order);

        return match ($result) {
            'closed' => redirect()->route('orders.show', $order->id),
            'empty' => redirect()->route('cart.show'),
            'confirmed' => redirect()->route('orders.show', $order->id)->with('confirmed', true),
        };
    }

    public function updateCart(CartRequest $request, Order $order): RedirectResponse
    {
        // Prevent users from modifying another user's order.
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        if (! $order->is_open) {
            return redirect()->route('orders.show', $order->id);
        }

        Gate::forUser($user)->authorize('update', $order);

        /** @var array{products: array<array-key, int|string>, store_id: string} $validated */
        $validated = $request->validated();
        $updated = $this->cartManager->update(
            $user,
            $order,
            $validated['products'],
            $validated['store_id'],
        );

        if (! $updated) {
            return redirect()->route('orders.show', $order->id);
        }

        $order->refresh();
        if (! $order->products()->exists()) {
            return redirect()->route('home');
        }

        return redirect()->route('cart.show');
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
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        abort_unless(! $order->is_open, 404);
        Gate::forUser($user)->authorize('collect', $order);

        $collected = $this->cartManager->collect($order);

        return redirect()->route('admin.orders.pending')
            ->with('status', $collected ? __('cart.collection_saved') : __('cart.already_collected'));
    }

    /**
     * Show a confirmed order. Open orders are sent back to the cart.
     */
    public function show(Order $order): View|RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        Gate::forUser($user)->authorize('view', $order);

        if ($order->is_open == 1) {
            return redirect()->route('cart.show');
        }

        $totalPrice = $order->confirmedTotal();
        // State 2 announces a fresh confirmation; state 0 is a later visit.
        $messageState = session('confirmed') ? 2 : 0;
        $store = Store::findOrFail($order->store_id)->town;

        return view('orders.confirmation', ['order' => $order, 'messageState' => $messageState, 'totalPrice' => $totalPrice, 'store' => $store]);
    }
}
