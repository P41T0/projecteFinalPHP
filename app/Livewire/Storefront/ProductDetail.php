<?php

namespace App\Livewire\Storefront;

use App\Actions\Cart\CartManager;
use App\Livewire\Concerns\ThrottlesActions;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ProductDetail extends Component
{
    use ThrottlesActions;

    #[Locked]
    public string $productId = '';

    public function mount(Product $product): void
    {
        $this->productId = (string) $product->id;
    }

    public function add(CartManager $cartManager): void
    {
        if (! Auth::check()) {
            session()->put('url.intended', route('catalog.product', $this->productId));
            $this->redirectRoute('login');

            return;
        }

        $user = $this->throttle('cart-add', 30);
        $cartManager->add($user, Product::query()->findOrFail($this->productId));

        $this->dispatch('cart-updated');
        $this->dispatch('toast', message: __('cart.added'), href: route('cart.show'), linkLabel: __('cart.view_cart'));
    }

    public function render(): View
    {
        return view('livewire.storefront.product-detail', [
            'product' => Product::query()->with(['section', 'stores', 'images'])->findOrFail($this->productId),
        ]);
    }
}
