<?php

namespace App\Http\Controllers;

use App\Actions\Cart\CartManager;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function __construct(private readonly CartManager $cartManager) {}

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
}
