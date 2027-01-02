<?php

namespace App\Livewire\Storefront;

use App\Models\Order;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OrderConfirmation extends Component
{
    #[Locked]
    public string $orderId = '';

    // Distinguishes a fresh confirmation from a later visit.
    #[Locked]
    public bool $justConfirmed = false;

    public function mount(Order $order): void
    {
        Gate::authorize('view', $order);

        if ($order->is_open) {
            $this->redirectRoute('cart.show');

            return;
        }

        $this->orderId = (string) $order->id;
        $this->justConfirmed = (bool) session('confirmed');
    }

    public function render(): View
    {
        $order = Order::query()->with('products')->find($this->orderId);

        return view('livewire.storefront.order-confirmation', [
            'order' => $order,
            'total' => $order?->confirmedTotal() ?? '0.00',
            'store' => $order === null ? '' : Store::query()->findOrFail($order->store_id)->town,
        ]);
    }
}
