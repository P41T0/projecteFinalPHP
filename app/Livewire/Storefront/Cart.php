<?php

namespace App\Livewire\Storefront;

use App\Actions\Cart\CartManager;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Cart extends Component
{
    use ThrottlesActions;

    private const int MAX_QUANTITY = 10;

    #[Locked]
    public string $orderId = '';

    /** @var array<array-key, mixed> */
    public array $quantities = [];

    public string $storeId = '';

    public function mount(): void
    {
        $this->loadOrder();
    }

    public function updatedQuantities(): void
    {
        $this->save(app(CartManager::class));
    }

    public function updatedStoreId(): void
    {
        $this->save(app(CartManager::class));
    }

    public function increment(string $productId, CartManager $cartManager): void
    {
        $this->step($productId, 1, $cartManager);
    }

    public function decrement(string $productId, CartManager $cartManager): void
    {
        $this->step($productId, -1, $cartManager);
    }

    // Removing a line keeps the saved pickup store and discards any invalid pending input.
    public function remove(string $productId, CartManager $cartManager): void
    {
        $user = $this->throttle('cart-update', 60);
        $order = $this->openOrder($user);
        if ($order !== null) {
            $this->persist($cartManager, $user, $order, [$productId => 0], $order->store_id);
        }
    }

    public function save(CartManager $cartManager): bool
    {
        $user = $this->throttle('cart-update', 60);
        $order = $this->openOrder($user);
        if ($order === null) {
            return false;
        }

        /** @var array{quantities: array<array-key, int|string>, storeId: string} $validated */
        $validated = $this->validate([
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'integer', 'min:0', 'max:'.self::MAX_QUANTITY],
            'storeId' => ['required', 'uuid', 'exists:stores,id'],
        ]);

        // Lines added or removed elsewhere must be reviewed before anything is saved or confirmed.
        $lineIds = $order->products->modelKeys();
        $shownIds = array_keys($validated['quantities']);
        if (array_diff($shownIds, $lineIds) !== [] || array_diff($lineIds, $shownIds) !== []) {
            $this->loadOrder();
            $this->addError('products', __('cart.changed'));
            $this->dispatch('cart-updated');

            return false;
        }

        return $this->persist($cartManager, $user, $order, $validated['quantities'], $validated['storeId']);
    }

    public function confirm(CartManager $cartManager): void
    {
        $user = $this->throttle('order-confirm', 60);
        $this->dispatch('modal-close', name: 'confirm-order');

        // Confirm exactly what is shown: pending input is validated and saved first.
        if (! $this->save($cartManager)) {
            return;
        }

        $order = $this->openOrder($user);
        if ($order === null) {
            return;
        }

        Gate::forUser($user)->authorize('confirm', $order);
        $result = $cartManager->confirm($user, $order);
        $this->dispatch('cart-updated');

        if ($result === 'confirmed') {
            session()->flash('confirmed', true);
        }

        if ($result !== 'empty') {
            $this->redirectRoute('orders.show', $order->id);
        }
    }

    public function render(): View
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $order = $this->orderId === '' ? null : $user->orders()
            ->where('is_open', true)
            ->with('products.images')
            ->find($this->orderId);

        $total = '0.00';
        foreach ($order->products ?? [] as $product) {
            $total = bcadd($total, bcmul($product->price, (string) $product->pivot->quantity, 2), 2);
        }

        return view('livewire.storefront.cart', [
            'order' => $order,
            'total' => $total,
            'productCount' => $order?->products->count() ?? 0,
            'stores' => Store::query()->orderBy('town')->get(),
            'maxQuantity' => self::MAX_QUANTITY,
        ]);
    }

    private function step(string $productId, int $amount, CartManager $cartManager): void
    {
        $current = $this->quantities[$productId] ?? null;
        if (is_numeric($current)) {
            $this->quantities[$productId] = max(1, min(self::MAX_QUANTITY, (int) $current + $amount));
            $this->save($cartManager);
        }
    }

    /**
     * @param  array<array-key, int|string>  $quantities
     */
    private function persist(CartManager $cartManager, User $user, Order $order, array $quantities, string $storeId): bool
    {
        Gate::forUser($user)->authorize('update', $order);

        if (! $cartManager->update($user, $order, $quantities, $storeId)) {
            $this->redirectRoute('orders.show', $order->id);

            return false;
        }

        $this->loadOrder();
        $this->resetValidation();
        $this->dispatch('cart-updated');

        return true;
    }

    // The order may have been confirmed in another tab, in which case its summary is shown.
    private function openOrder(User $user): ?Order
    {
        $order = $this->orderId === '' ? null : $user->orders()->find($this->orderId);
        if ($order !== null && ! $order->is_open) {
            $this->redirectRoute('orders.show', $order->id);

            return null;
        }

        return $order;
    }

    private function loadOrder(): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        $order = $user->orders()->where('is_open', true)->with('products')->first();
        $this->orderId = (string) ($order->id ?? '');
        $this->storeId = $order->store_id ?? '';
        $this->quantities = [];
        foreach ($order->products ?? [] as $product) {
            $this->quantities[$product->id] = (int) $product->pivot->quantity;
        }
    }
}
