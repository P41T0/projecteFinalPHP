<?php

namespace App\Livewire\Admin;

use App\Actions\Cart\CartManager;
use App\Livewire\Concerns\AuthorizesAdmin;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class PendingOrders extends Component
{
    use AuthorizesAdmin;
    use WithPagination;

    #[Locked]
    public string $status = '';

    public function collect(string $orderId, CartManager $cartManager): void
    {
        $order = Order::query()->findOrFail($orderId);
        abort_unless(! $order->is_open, 404);
        $user = Auth::user();
        abort_unless($user instanceof User, 403);
        Gate::forUser($user)->authorize('collect', $order);

        $this->status = $cartManager->collect($order) ? __('cart.collection_saved') : __('cart.already_collected');
        $this->dispatch('toast', message: $this->status, variant: 'success');
    }

    public function render(): View
    {
        $orders = Order::query()->where('is_open', false)->whereNull('collected_at')
            ->with(['user', 'store', 'products'])
            ->orderBy('created_at')->orderBy('id')
            ->paginate(15);

        // Collecting the last order of the last page leaves that page empty.
        if ($orders->isEmpty() && $orders->currentPage() > 1) {
            $this->previousPage();

            return $this->render();
        }

        return view('livewire.admin.pending-orders', ['orders' => $orders]);
    }
}
